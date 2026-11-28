import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, render, screen } from '@testing-library/react';
import { LoyaltyCard } from '../../resources/js/cards';
import { safeNext } from '../../resources/js/types';

afterEach(cleanup);

describe('Loyalty card', () => {
  it('renders the configured title and reward', () => {
    render(<LoyaltyCard name="Weekend Coffee" reward="Free espresso" type="stamps" target={8} balance={3} template="Neighborhood Coffee"/>);
    expect(screen.getByText('Weekend Coffee')).toBeTruthy();
    expect(screen.getByText('Free espresso')).toBeTruthy();
  });
});
describe('Post-registration destination', () => {
  it('keeps a valid enrollment URL and rejects external destinations', () => {
    expect(safeNext('/join/card-123')).toBe('/join/card-123');
    expect(safeNext('//example.invalid/join/card-123')).toBeNull();
  });
});
