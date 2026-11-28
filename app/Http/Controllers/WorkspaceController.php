<?php

namespace App\Http\Controllers;

use App\Domain\Loyalty;
use App\Domain\Tenant;
use App\Domain\Workspace;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceController
{
    public function state(Request $request, Workspace $workspace): array
    {
        $user = $request->user();
        if ($user->role === 'customer') {
            return $workspace->customer($user);
        }
        if ($user->role === 'admin') {
            return ['user' => $user, 'business' => null, 'admin_url' => '/admin'];
        }
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'page' => ['nullable', 'integer', 'min:1'], 'search' => ['nullable', 'string', 'max:100']]);
        abort_if(isset($data['from'],$data['to']) && $data['from'] > $data['to'], 422, 'Choose a valid date range.');

        return $workspace->merchant($user, $data);
    }

    public function lookup(Request $request, Workspace $workspace): array
    {
        $business = Tenant::business($request->user());
        $data = $request->validate(['code' => ['required', 'string', 'max:80']]);
        $membership = $workspace->cards()->where('m.business_id', $business->id)->where('m.code', $data['code'])->firstOrFail();
        $program = Program::findOrFail($membership->program_id);
        $branch = $request->user()->branch_id;
        abort_if($branch && $program->eligible_branches && ! in_array($branch, $program->eligible_branches, true), 403);

        return ['membership' => $workspace->card($membership)];
    }

    public function award(Request $request, Loyalty $loyalty): array
    {
        $adjust = $request->is('api/adjust');
        $data = $request->validate([
            'membership_id' => ['required', 'integer'], 'branch_id' => ['required', 'integer'], 'amount' => [$adjust ? 'required' : 'sometimes', 'integer', $adjust ? 'between:-100000,100000' : 'between:1,100000', 'not_in:0'],
            'purchase_minor' => ['nullable', 'integer', 'between:0,1000000000'], 'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
            'reason' => [$adjust ? 'required' : 'nullable', 'string', 'max:250'],
        ]);
        Tenant::business($request->user());

        return $loyalty->award($request->user(), $data, $adjust);
    }

    public function verifyReward(Request $request, Loyalty $loyalty): array
    {
        $data = $request->validate(['branch_id' => 'required|integer', 'token' => 'required|string|max:100']);

        return $loyalty->verify($request->user(), (int) $data['branch_id'], $data['token']);
    }

    public function redeem(Request $request, Loyalty $loyalty): array
    {
        Tenant::business($request->user());

        return $loyalty->redeem($request->user(), $request->validate(['branch_id' => ['required', 'integer'], 'token' => ['required', 'string', 'max:100'], 'idempotency_key' => ['required', 'string', 'min:8', 'max:100']]));
    }

    public function reverse(Request $request, Loyalty $loyalty, int $id): array
    {
        Tenant::business($request->user());

        return $loyalty->reverse($request->user(), $id, $request->validate(['branch_id' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:250'], 'idempotency_key' => ['required', 'string', 'min:8', 'max:100']]));
    }

    public function customerExport(Request $request, Workspace $workspace)
    {
        $business = Tenant::business($request->user(), 'manage');
        Tenant::audit($business->id, $request->user()->id, 'export.customers');

        return response()->streamDownload(function () use ($business, $workspace) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Program', 'Balance', 'Target', 'Enrolled'], ',', '"', '');
            foreach ($workspace->cards()->where('m.business_id', $business->id)->orderBy('m.id')->cursor() as $row) {
                $row = $workspace->card($row);
                $cells = array_map(fn ($value) => preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/u', (string) $value) ? "'".$value : $value, [$row->name, $row->email, $row->program_name, $row->balance, $row->target, $row->created_at]);
                fputcsv($out, $cells, ',', '"', '');
            }
            fclose($out);
        }, 'tenth-customers.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function selfExport(Request $request, Workspace $workspace)
    {
        abort_unless($request->user()->role === 'customer', 403);
        Tenant::audit(null, $request->user()->id, 'export.personal');

        return response()->json($workspace->customer($request->user(), true), 200, ['Content-Disposition' => 'attachment; filename="my-tenth-data.json"', 'Cache-Control' => 'private, no-store']);
    }

    public function analyticsExport(Request $request, Workspace $workspace)
    {
        abort_unless(in_array($request->user()->role, ['owner', 'manager']), 403);
        $state = $this->state($request, $workspace);
        Tenant::audit($request->user()->business_id, $request->user()->id, 'export.analytics');

        return response()->streamDownload(function () use ($state) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Metric', 'Value'], ',', '"', '');
            foreach ($state['metrics'] as $key => $value) {
                if (is_scalar($value)) {
                    fputcsv($out, [$key, $value], ',', '"', '');
                }
            }
            fclose($out);
        }, 'tenth-analytics.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function plans(): array
    {
        $plans = DB::table('subscription_plans')->where('active', true)->orderBy('monthly_price')->get();
        foreach ($plans as $plan) {
            $plan->currency = 'USD';
            $plan->monthly_price_minor = $plan->monthly_price;
        }

        return ['plans' => $plans];
    }
}
