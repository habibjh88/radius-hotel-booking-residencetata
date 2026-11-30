<?php
/**
 * An employee's own CMU amount (client request, 2026-11-29).
 *
 * @package RadiusTheme\RadiusHotelBookingTata\Payroll
 */

namespace RadiusTheme\RadiusHotelBookingTata\Payroll;

defined( 'ABSPATH' ) || exit;

/**
 * CMU (Couverture Maladie Universelle) is a fixed amount a month per covered
 * person, so it differs per employee (the employee, a spouse, children). The
 * hotel-wide amount is the CMU row of Settings → Côte d'Ivoire payroll →
 * Social contributions; this class keeps, per employee, an amount that
 * replaces it on that employee's payslips (0 = no CMU; none saved = the
 * hotel-wide amount). Typed on the employee's Pay tab (CmuController).
 *
 * The amount reaches the calculator through Pro's
 * `rtbp_pro_payroll_statutory_settings` (as `cmu_amount`), so it is frozen
 * with each pay run line: changing it later never changes a past payslip.
 */
final class EmployeeCmu {

	/**
	 * Employee id => amount (a decimal string, per month). Not autoloaded.
	 */
	public const OPTION = 'rtbp_tata_cmu_amounts';

	/**
	 * Highest amount accepted a month.
	 */
	public const MAX = 10000000;

	/**
	 * Hooks (Pro's payroll filter; the API when Pro's request guard exists).
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'rtbp_pro_payroll_statutory_settings', array( self::class, 'statutory' ), 10, 2 );
		if ( trait_exists( '\\RadiusTheme\\RadiusHotelBookingPro\\Access\\GuardsRequests' ) ) {
			add_action( 'rtbp_register_addon_routes', array( CmuController::class, 'routes' ) );
		}
	}

	/**
	 * `rtbp_pro_payroll_statutory_settings`: the employee's own amount, when set.
	 *
	 * @param mixed $settings    Name => value.
	 * @param mixed $employee_id The employee (older Pro passes none).
	 * @return array
	 */
	public static function statutory( $settings, $employee_id = 0 ): array {
		$settings = is_array( $settings ) ? $settings : array();
		$amount   = self::get( (int) $employee_id );
		if ( null !== $amount ) {
			$settings['cmu_amount'] = $amount;
		}
		return $settings;
	}

	/**
	 * The employee's own amount, or null for the hotel-wide one.
	 *
	 * @param int $employee_id Pro employee id.
	 * @return string|null Decimal string.
	 */
	public static function get( int $employee_id ): ?string {
		if ( $employee_id <= 0 ) {
			return null;
		}
		$all   = self::all();
		$value = $all[ $employee_id ] ?? null;
		return null === $value ? null : self::normalize( $value );
	}

	/**
	 * Save (null: back to the hotel-wide amount).
	 *
	 * @param int         $employee_id Pro employee id.
	 * @param string|null $amount      Normalised amount, or null.
	 * @return void
	 */
	public static function set( int $employee_id, ?string $amount ): void {
		$all = self::all();
		if ( null === $amount ) {
			unset( $all[ $employee_id ] );
		} else {
			$all[ $employee_id ] = $amount;
		}
		update_option( self::OPTION, $all, false );
	}

	/**
	 * The hotel-wide CMU amount (the employee-side CMU row of Social
	 * contributions), or null when there is none.
	 *
	 * @return string|null
	 */
	public static function hotelAmount(): ?string {
		foreach ( StatutorySettings::contributionRows() as $row ) {
			if ( 'CMU' === strtoupper( (string) ( $row['code'] ?? '' ) )
				&& 'employer' !== ( $row['side'] ?? '' )
				&& 'amount' === ( $row['type'] ?? '' ) ) {
				return self::normalize( $row['amount'] ?? 0 );
			}
		}
		return null;
	}

	/**
	 * A valid amount as a decimal string, or null: 0 to MAX, at most two decimals.
	 *
	 * @param mixed $value Value.
	 * @return string|null
	 */
	public static function normalize( $value ): ?string {
		if ( ! is_scalar( $value ) ) {
			return null;
		}
		$text = trim( str_replace( ',', '.', (string) $value ) );
		if ( ! preg_match( '/^\d{1,9}(\.\d{1,2})?$/', $text ) || (float) $text > self::MAX ) {
			return null;
		}
		// "3000.50" stays, "3000.00" / "3000" become "3000".
		$text = false !== strpos( $text, '.' ) ? rtrim( rtrim( $text, '0' ), '.' ) : $text;
		// No leading zeros ("007" → "7"), but keep one before a point ("0.5").
		$text = ltrim( $text, '0' );
		return '' === $text || '.' === $text[0] ? '0' . $text : $text;
	}

	/**
	 * Every saved amount.
	 *
	 * @return array<int, string>
	 */
	private static function all(): array {
		$value = get_option( self::OPTION, array() );
		return is_array( $value ) ? $value : array();
	}
}
