<?php

namespace App\Http\Controllers;

use App\Domain\Loyalty;
use App\Domain\Tenant;
use App\Http\Requests\ProgramRequest;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Membership;
use App\Models\Program;
use App\Services\Entitlements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProgramController
{
    public function save(ProgramRequest $request, ?int $id = null): array
    {
        $business = Tenant::business($request->user(), 'manage');

        return DB::transaction(function () use ($business, $request, $id) {
            Business::lockForUpdate()->findOrFail($business->id);
            Entitlements::assertOperational($business->id);
            $program = $id === null ? new Program(['business_id' => $business->id, 'public_id' => Str::uuid()]) : Program::where('business_id', $business->id)->findOrFail($id);
            $data = $request->validated();
            if (! $id) {
                Entitlements::assertCanAdd($business->id, 'programs');
            }
            if ($id && isset($data['type']) && $program->type !== $data['type']) {
                abort_if(Membership::where('program_id', $id)->exists(), 422, 'A program with members must keep its original type.');
            }
            if (($data['status'] ?? null) === 'published') {
                $data['status'] = 'active';
            }
            $program->fill($data);
            abort_if($program->starts_at && $program->ends_at && $program->ends_at < $program->starts_at, 422, 'The end date precedes the start date.');
            if ($selected = $program->eligible_branches) {
                abort_unless(Branch::where('business_id', $business->id)->whereIn('id', $selected)->count() === count($selected), 422, 'Select branches in this business.');
            }
            $changed = $program->isDirty();
            $program->save();
            if ($changed) {
                $program->recordVersion($request->user()->id);
            }
            Tenant::audit($business->id, $request->user()->id, $id ? 'program.updated' : 'program.created', ['program_id' => $program->id]);

            return ['ok' => true, 'program' => $program->refresh()];
        }, 3);
    }

    public function branch(Request $request, ?int $id = null): array
    {
        $business = Tenant::business($request->user(), 'manage');
        $data = $request->validate(['name' => [$id ? 'sometimes' : 'required', 'string', 'max:120'], 'address' => ['nullable', 'string', 'max:255'], 'contact' => ['nullable', 'string', 'max:255'], 'opening_hours' => ['nullable', 'string', 'max:255'], 'active' => ['sometimes', 'boolean']]);

        return DB::transaction(function () use ($business, $request, $id, $data) {
            Business::lockForUpdate()->findOrFail($business->id);
            Entitlements::assertOperational($business->id);
            $branch = $id ? Branch::where('business_id', $business->id)->findOrFail($id) : new Branch(['business_id' => $business->id]);
            if (! $id) {
                Entitlements::assertCanAdd($business->id, 'branches');
            }
            $branch->fill($data)->save();
            Tenant::audit($business->id, $request->user()->id, $id ? 'branch.updated' : 'branch.created', ['branch_id' => $branch->id]);

            return ['ok' => true, 'branch' => $branch->refresh()];
        }, 3);
    }

    public function info(Request $request, string $publicId): array
    {
        $program = Program::where('public_id', $publicId)->where('status', 'active')->firstOrFail();
        $business = Business::findOrFail($program->business_id);
        abort_unless($business->status === 'active' && $business->demo_group === ($request->user()?->demo_group ?? $request->session()->get('demo_group')), 404);

        return ['program' => $program, 'business' => $business->only(['name', 'slug', 'category']), 'available' => Loyalty::available($program)];
    }
}
