<?php
/**
 * The Ivorian law behind each payroll item (R5).
 *
 * @package RadiusTheme\RadiusHotelBookingTata\Payroll
 */

namespace RadiusTheme\RadiusHotelBookingTata\Payroll;

defined( 'ABSPATH' ) || exit;

/**
 * Defaults for Pro's Settings → Payroll → Legal references (`legalRefs`),
 * printed under each item of the payslip and of the final settlement ("solde
 * de tout compte"). Only defaults: the hotel can change any of them, and
 * should have its accountant confirm them before go-live.
 *
 * Checked on 2026-11-26 against the "Code du travail ivoirien + CCI, édition
 * 2025" compilation (Loi n° 2015-532 du 20 juillet 2015 as amended by
 * Ordonnance n° 2021-902 du 22 décembre 2021; Convention collective
 * interprofessionnelle du 19 juillet 1977, extended to every sector by
 * Arrêté n° 1 MTIC/CAB du 3 janvier 1978) and the DGI's 2022 tax doctrine.
 * The transport allowance arrêté and the ITS articles come from secondary
 * sources (a DGI note, the press). The references are legal citations, so they
 * stay in French whatever the dashboard language.
 */
final class IvorianLegalReferences {

	/**
	 * Item key => reference.
	 *
	 * @return array<string, string>
	 */
	public static function defaults(): array {
		$refs = array(
			// The receipt itself: not binding on the worker (32.6); salary claims prescribe in 2 years (33.5).
			'settlement_receipt'   => 'Code du travail, art. 32.6 et 33.5 (Loi n° 2015-532 du 20 juillet 2015)',
			'salary_due'           => 'Code du travail, art. 32.7',
			'overtime_pay'         => 'Décret n° 96-203 du 7 mars 1996, art. 24 ; CCI, art. 51',
			'paid_time_off'        => 'Code du travail, art. 25.1',
			'sick_pay'             => 'Code du travail, art. 16.7 ; CCI, art. 29',
			'commission'           => 'Code du travail, art. 31.9 et 32.3',
			'transportation'       => 'CCI, art. 56 ; Arrêté n° 2020-012/MEPS/CAB du 30 janvier 2020',
			'gratification'        => 'CCI, art. 53',
			'vacation_pay'         => 'Code du travail, art. 25.7 ; CCI, art. 71',
			'leave_compensation'   => 'Code du travail, art. 25.8 ; CCI, art. 72',
			'notice_pay'           => 'Code du travail, art. 18.6 et 18.7 ; CCI, art. 34',
			'severance_pay'        => 'Code du travail, art. 18.16 ; Décret n° 2017-210 du 30 mars 2017 ; CCI, art. 39',
			'end_of_contract_pay'  => 'Code du travail, art. 15.8',
			'retirement_pay'       => 'Code du travail, art. 18.3 ; Décret n° 2017-210 du 30 mars 2017, art. 5 ; CCI, art. 40',
			'damages'              => 'Code du travail, art. 18.15',
			'notice_not_worked'    => 'Code du travail, art. 18.7',
			'advance'              => 'Code du travail, art. 34.1 à 34.4 ; Décret n° 2014-370 du 18 juin 2014',
			'balance_owed'         => 'Code du travail, art. 34.1',
			'income_tax'           => 'Code général des impôts, art. 115 et suivants (ITS)',
			'social_contributions' => 'Code de prévoyance sociale (Loi n° 99-477 du 2 août 1999)',
		);
		// The seniority bonus rule (its key is made when the rule is created).
		$section = defined( '\\RadiusTheme\\RadiusHotelBookingPro\\Payroll\\PayrollSettings::SECTION' ) ? \RadiusTheme\RadiusHotelBookingPro\Payroll\PayrollSettings::SECTION : 'payroll';
		$option  = get_option( 'rtbp_' . $section . '_settings', array() );
		foreach ( (array) ( is_array( $option ) ? ( $option['bonusRules'] ?? array() ) : array() ) as $rule ) {
			if ( is_array( $rule ) && SeniorityBonus::KIND === ( $rule['kind'] ?? '' ) && '' !== sanitize_key( (string) ( $rule['key'] ?? '' ) ) ) {
				$refs[ 'bonus_rule:' . sanitize_key( (string) $rule['key'] ) ] = 'CCI, art. 55 ; Code du travail, art. 31.4';
			}
		}
		return $refs;
	}
}
