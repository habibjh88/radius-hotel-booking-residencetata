<?php
/**
 * Residence TATA's local defaults and numbering rules.
 *
 * @package RadiusTheme\RadiusHotelBookingTata\Settings
 */

namespace RadiusTheme\RadiusHotelBookingTata\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * What is particular to a hotel in Côte d'Ivoire, kept out of the free
 * plugin (a global product):
 *
 * - Phone fields start on Côte d'Ivoire (`rtbp_settings_schema` default).
 * - Wave and Orange Money are offered as payment methods on a fresh
 *   install, beside cash and bank transfer. The dashboard shows Orange
 *   Money as OM and cash as Cash (R1 client review), also on a site whose
 *   methods were saved before short names existed (fill_short_names()).
 * - Ivorian numbers (`rtbp_phone_to_e164`): 10 digits since 31 January
 *   2021, a 2-digit operator prefix before the old 8 digits (mobile 01 Moov,
 *   05 MTN, 07 Orange; fixed 21, 25, 27). An old 8-digit **mobile** number
 *   is converted by the published rule — its second digit picks the
 *   operator: 0–3 → 01, 4–6 → 05, 7–9 → 07. An old 8-digit fixed number
 *   (first digit 2 or 3) is not guessed: it is refused.
 * - Pro's Attendance feature starts switched on (`rtbp_pro_features`): staff
 *   without a login are recorded by a manager and paid from it (M19). The
 *   hotel can still switch it off under Settings → Pro features.
 * - Pro's Final settlements feature starts switched on (R5); payslips and
 *   final settlements print in French, "fait à Abidjan", with the Ivorian
 *   legal reference of each item (IvorianLegalReferences).
 */
final class LocalDefaults {

	/**
	 * Côte d'Ivoire's calling code.
	 */
	private const CODE = '225';

	/**
	 * Set once the short names were filled into saved methods.
	 */
	private const SHORT_NAMES_DONE = 'rtbp_tata_payment_short_names';

	/**
	 * Short names by method key (free 1.0.0.1+: methods have a `short` name).
	 */
	private const SHORT_NAMES = array(
		'cash'         => 'Cash',
		'orange_money' => 'OM',
	);

	/**
	 * Set once the hotel's Wave link and Orange Money number were filled into
	 * saved methods.
	 */
	private const ACCOUNTS_DONE = 'rtbp_tata_payment_accounts';

	/**
	 * Option set once the saved same-day cut-off was moved off the old 14:00.
	 */
	private const CUTOFF_DONE = 'rtbp_tata_same_day_cutoff';

	/**
	 * Where guests pay, by method key (client, 2026-12-02).
	 */
	private const ACCOUNTS = array(
		'wave'         => 'https://pay.wave.com/m/M_pOyaByeFzk2N/c/ci/',
		'orange_money' => '0788154302',
	);

	/**
	 * The first instructions, before the link and number existed (English).
	 */
	private const OLD_INSTRUCTIONS = array(
		'wave'         => 'Send {amount} by Wave before {deadline}, with {reference} as the message.',
		'orange_money' => 'Send {amount} by Orange Money before {deadline}, with {reference} as the message.',
	);

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'rtbp_settings_schema', array( self::class, 'defaults' ) );
		add_filter( 'rtbp_phone_to_e164', array( self::class, 'phone' ), 10, 3 );
		// Free 1.0.0.1 UNRELEASE: our saved "Transaction ID" default shows in the reader's language.
		add_filter( 'rtbp_payment_default_texts', array( self::class, 'payment_texts' ) );
		// Free 1.0.0.1 UNRELEASE: our activity sentences show in the reader's language too.
		add_filter( 'rtbp_activity_text_domains', array( self::class, 'activity_domains' ) );
		// Free 1.0.0.1 UNRELEASE: our Wave / Orange Money instructions show in the guest's language.
		add_filter( 'rtbp_payment_text_domains', array( self::class, 'activity_domains' ) );
		// `rtbp_pro_features` is hooked in Plugin's constructor: Pro reads it before this runs.
		// On any page an administrator opens (the hotel works in the front-end dashboard).
		add_action( 'init', array( self::class, 'fill_short_names' ), 20 );
		add_action( 'init', array( self::class, 'fill_accounts' ), 21 );
		add_action( 'init', array( self::class, 'fix_cutoff' ), 22 );
	}

	/**
	 * Once: a same-day cut-off saved at the free plugin's old 14:00 becomes
	 * 23:59, like the old system (after 14:00 it hid every stay starting later
	 * today). Any other time the hotel chose is kept.
	 *
	 * @return void
	 */
	public static function fix_cutoff(): void {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$free = '\\RadiusTheme\\RadiusHotelBooking\\';
		if ( get_option( self::CUTOFF_DONE ) || ! function_exists( 'rtbp_setting' )
			|| ! class_exists( $free . 'Core\\Container\\Container' ) || ! class_exists( $free . 'Services\\SettingsService' ) ) {
			return;
		}
		try {
			if ( '14:00' === (string) rtbp_setting( 'booking', 'sameDayCutoff', '' ) ) {
				\RadiusTheme\RadiusHotelBooking\Core\Container\Container::resolve( \RadiusTheme\RadiusHotelBooking\Services\SettingsService::class )
					->updateSection( 'booking', array( 'sameDayCutoff' => '23:59' ) );
			}
			update_option( self::CUTOFF_DONE, 1 );
		} catch ( \Throwable $e ) {
			// Tried again on the next admin page; the time can also be set in Settings → Booking rules.
			unset( $e );
		}
	}

	/**
	 * Pro features on by default for the hotel. Only the default changes: a
	 * switch the hotel saved is kept. Without Pro, or with a Pro that has no
	 * such feature, nothing happens.
	 *
	 * @param array $features Feature key => definition.
	 * @return array
	 */
	public static function features( $features ): array {
		$features = (array) $features;
		if ( isset( $features['attendance'] ) && is_array( $features['attendance'] ) ) {
			$features['attendance']['default'] = true;
		}
		// R5: final settlements ("solde de tout compte") when a worker leaves.
		if ( isset( $features['final_settlement'] ) && is_array( $features['final_settlement'] ) ) {
			$features['final_settlement']['default'] = true;
		}
		// M20: hotel expenses with receipt photos.
		if ( isset( $features['expenses'] ) && is_array( $features['expenses'] ) ) {
			$features['expenses']['default'] = true;
		}
		return $features;
	}

	/**
	 * Once: give saved Cash and Orange Money methods their short names, unless
	 * the hotel already typed one. A fresh install gets them from the defaults.
	 *
	 * @return void
	 */
	public static function fill_short_names(): void {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$free = '\\RadiusTheme\\RadiusHotelBooking\\';
		if ( get_option( self::SHORT_NAMES_DONE ) || ! function_exists( 'rtbp_setting' )
			|| ! defined( $free . 'Settings\\PaymentSettings::SHORT_LENGTH' )
			|| ! class_exists( $free . 'Core\\Container\\Container' ) || ! class_exists( $free . 'Services\\SettingsService' ) ) {
			return;
		}
		$methods = (array) rtbp_setting( 'payments', 'methods', array() );
		$changed = false;
		foreach ( $methods as $index => $method ) {
			$key = (string) ( $method['key'] ?? '' );
			if ( isset( self::SHORT_NAMES[ $key ] ) && '' === (string) ( $method['short'] ?? '' ) ) {
				$methods[ $index ]['short'] = self::SHORT_NAMES[ $key ];
				$changed                    = true;
			}
		}
		try {
			if ( $changed ) {
				\RadiusTheme\RadiusHotelBooking\Core\Container\Container::resolve( \RadiusTheme\RadiusHotelBooking\Services\SettingsService::class )
					->updateSection( 'payments', array( 'methods' => $methods ) );
			}
			update_option( self::SHORT_NAMES_DONE, 1 );
		} catch ( \Throwable $e ) {
			// Tried again on the next admin page; the names can also be typed in Settings → Payments.
			unset( $e );
		}
	}

	/**
	 * Wave / Orange Money instructions, pointing at the link or number below.
	 *
	 * @param string $key Method key.
	 * @param bool   $old The first wording, before the link and number.
	 * @return string In the current language.
	 */
	private static function instruction( string $key, bool $old = false ): string {
		if ( $old ) {
			return 'wave' === $key
				/* translators: Keep the {…} merge tags as they are. */
				? __( 'Send {amount} by Wave before {deadline}, with {reference} as the message.', 'radius-hotel-booking-residencetata' )
				/* translators: Keep the {…} merge tags as they are. */
				: __( 'Send {amount} by Orange Money before {deadline}, with {reference} as the message.', 'radius-hotel-booking-residencetata' );
		}
		return 'wave' === $key
			/* translators: Keep the {…} merge tags as they are. */
			? __( 'Pay {amount} with Wave using the link below before {deadline}, with {reference} as the message.', 'radius-hotel-booking-residencetata' )
			/* translators: Keep the {…} merge tags as they are. */
			: __( 'Send {amount} by Orange Money to the number below before {deadline}, with {reference} as the message.', 'radius-hotel-booking-residencetata' );
	}

	/**
	 * Once: give saved Wave and Orange Money methods the hotel's link and
	 * number. Only an empty account is filled, and only the first wording of
	 * the instructions is replaced: whatever the hotel typed is kept. A fresh
	 * install gets them from the defaults.
	 *
	 * @return void
	 */
	public static function fill_accounts(): void {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$free = '\\RadiusTheme\\RadiusHotelBooking\\';
		if ( get_option( self::ACCOUNTS_DONE ) || ! function_exists( 'rtbp_setting' )
			|| ! class_exists( $free . 'Core\\Container\\Container' ) || ! class_exists( $free . 'Services\\SettingsService' ) ) {
			return;
		}
		$methods = (array) rtbp_setting( 'payments', 'methods', array() );
		$changed = false;
		foreach ( $methods as $index => $method ) {
			$key = (string) ( $method['key'] ?? '' );
			if ( ! isset( self::ACCOUNTS[ $key ] ) ) {
				continue;
			}
			if ( '' === trim( (string) ( $method['account'] ?? '' ) ) ) {
				$methods[ $index ]['account'] = self::ACCOUNTS[ $key ];
				$changed                      = true;
			}
			// Saved in English, or in the language active when first saved.
			$saved = (string) ( $method['instructions'] ?? '' );
			if ( self::OLD_INSTRUCTIONS[ $key ] === $saved ) {
				switch_to_locale( 'en_US' );
				$methods[ $index ]['instructions'] = self::instruction( $key );
				restore_previous_locale();
				$changed = true;
			} elseif ( self::instruction( $key, true ) === $saved ) {
				$methods[ $index ]['instructions'] = self::instruction( $key );
				$changed                           = true;
			}
		}
		try {
			if ( $changed ) {
				\RadiusTheme\RadiusHotelBooking\Core\Container\Container::resolve( \RadiusTheme\RadiusHotelBooking\Services\SettingsService::class )
					->updateSection( 'payments', array( 'methods' => $methods ) );
			}
			update_option( self::ACCOUNTS_DONE, 1 );
		} catch ( \Throwable $e ) {
			// Tried again on the next admin page; both can also be typed in Settings → Payments.
			unset( $e );
		}
	}

	/**
	 * `rtbp_settings_schema`: the hotel's defaults (saved settings win).
	 *
	 * @param array $sections Section => key => definition.
	 * @return array
	 */
	public static function defaults( $sections ): array {
		$sections = (array) $sections;
		if ( isset( $sections['phone']['defaultCountry'] ) ) {
			$sections['phone']['defaultCountry']['default'] = 'CI';
		}
		// FCFA, "15 000 CFA": the free plugin starts in US dollars until General is saved.
		$currency = array(
			'currencyCode'      => 'XOF',
			'currencySymbol'    => 'CFA',
			'currencyPosition'  => 'right_space',
			'thousandSeparator' => ' ',
			'decimalSeparator'  => ',',
			'decimals'          => 0,
		);
		foreach ( $currency as $key => $value ) {
			if ( isset( $sections['general'][ $key ] ) ) {
				$sections['general'][ $key ]['default'] = $value;
			}
		}
		// The old booking form: the arrival date only; a 24 h stay asks check-in and check-out when chosen.
		if ( isset( $sections['website']['searchDates'] ) ) {
			$sections['website']['searchDates']['default'] = 'arrival';
		}
		if ( isset( $sections['payments']['methods'] ) ) {
			$sections['payments']['methods']['default'] = array( self::class, 'payment_methods' );
		}
		// Pro's Social contributions start with the CNPS rows (the old system's values).
		if ( isset( $sections['payroll']['contributions'] ) && class_exists( '\\RadiusTheme\\RadiusHotelBookingTata\\Payroll\\StatutorySettings' ) ) {
			$sections['payroll']['contributions']['default'] = array( '\\RadiusTheme\\RadiusHotelBookingTata\\Payroll\\StatutorySettings', 'contributions' );
			// The work accident rate stays within the 2–5 % the law allows (CNPS).
			$sections['payroll']['contributions']['sanitize'] = \RadiusTheme\RadiusHotelBookingTata\Payroll\StatutorySettings::guardContributions( $sections['payroll']['contributions']['sanitize'] ?? null );
		}
		// Night, Sunday and holiday work paid, with the fixed-date public holidays (Pro's payroll settings).
		if ( isset( $sections['payroll']['premiums'] ) ) {
			$sections['payroll']['premiums']['default'] = array( \RadiusTheme\RadiusHotelBookingTata\Payroll\WorkPremiumDefaults::class, 'premiums' );
		}
		if ( isset( $sections['payroll']['holidays'] ) ) {
			$sections['payroll']['holidays']['default'] = array( \RadiusTheme\RadiusHotelBookingTata\Payroll\WorkPremiumDefaults::class, 'holidays' );
		}
		// R5: payslips and final settlements are handed over in French (the law), signed in Abidjan,
		// each item with its Ivorian legal reference.
		if ( isset( $sections['payroll']['documentLocale'] ) ) {
			$sections['payroll']['documentLocale']['default'] = 'fr_FR';
		}
		if ( isset( $sections['payroll']['settlementPlace'] ) ) {
			$sections['payroll']['settlementPlace']['default'] = 'Abidjan';
		}
		if ( isset( $sections['payroll']['legalRefs'] ) ) {
			$sections['payroll']['legalRefs']['default'] = array( \RadiusTheme\RadiusHotelBookingTata\Payroll\IvorianLegalReferences::class, 'defaults' );
		}
		// The desk sells a slot that has already started (a walk-in at 14:00 takes the Half Day), as the old system.
		if ( isset( $sections['booking']['deskStartedSlots'] ) ) {
			$sections['booking']['deskStartedSlots']['default'] = true;
		}
		// … and so does the website, until 30 minutes before the end (client review 5).
		if ( isset( $sections['booking']['startedSlotsWebsite'] ) ) {
			$sections['booking']['startedSlotsWebsite']['default'] = true;
		}
		// … overnight slots too: a guest at 22:00 books the 20:00→08:00 night online (client review, Dec 2026).
		if ( isset( $sections['booking']['startedSlotsWebsiteOvernight'] ) ) {
			$sections['booking']['startedSlotsWebsiteOvernight']['default'] = true;
		}
		// Off like the old booking form: today's passed "Midnight to 8 AM" shows Unavailable (client video, 7 Dec 2026).
		if ( isset( $sections['booking']['tonightSlots'] ) ) {
			$sections['booking']['tonightSlots']['default'] = false;
		}
		// The old system took same-day bookings until 23:59 (woocommerce_hbfwc_settings).
		if ( isset( $sections['booking']['sameDayEnabled'] ) ) {
			$sections['booking']['sameDayEnabled']['default'] = true;
		}
		if ( isset( $sections['booking']['sameDayCutoff'] ) ) {
			$sections['booking']['sameDayCutoff']['default'] = '23:59';
		}
		// Pro's cash register (R3-T7): the desk opens it before taking any payment.
		if ( isset( $sections['pro_cash_register']['requireOpen'] ) ) {
			$sections['pro_cash_register']['requireOpen']['default'] = true;
		}
		return $sections;
	}

	/**
	 * `rtbp_activity_text_domains` and `rtbp_payment_text_domains`: this
	 * add-on's text domain, where its saved English defaults are looked up.
	 *
	 * @param mixed $domains Text domains.
	 * @return array
	 */
	public static function activity_domains( $domains ): array {
		$domains   = (array) $domains;
		$domains[] = 'radius-hotel-booking-residencetata';
		return $domains;
	}

	/**
	 * `rtbp_payment_default_texts`: the English defaults this add-on saves, so
	 * the free plugin can show them translated.
	 *
	 * @param mixed $texts English text => translated text.
	 * @return array
	 */
	public static function payment_texts( $texts ): array {
		$texts = is_array( $texts ) ? $texts : array();
		$texts['Transaction ID'] = __( 'Transaction ID', 'radius-hotel-booking-residencetata' );
		return $texts;
	}

	/**
	 * Payment methods on a fresh install: the free plugin's, with Wave and
	 * Orange Money after cash, each requiring its transaction ID. Cash and
	 * card are taken at reception, so guests are not offered them (client,
	 * 2026-11-30): the dashboard only, where the free plugin knows the choice.
	 *
	 * @return array[]
	 */
	public static function payment_methods(): array {
		$methods = class_exists( '\\RadiusTheme\\RadiusHotelBooking\\Settings\\PaymentSettings' )
			? \RadiusTheme\RadiusHotelBooking\Settings\PaymentSettings::default_methods()
			: array();
		if ( defined( '\\RadiusTheme\\RadiusHotelBooking\\Settings\\PaymentSettings::SHOW_ON' ) ) {
			foreach ( $methods as $index => $method ) {
				if ( in_array( $method['key'] ?? '', array( 'cash', 'card' ), true ) ) {
					$methods[ $index ]['show_on'] = 'desk';
				}
			}
		}
		$local   = array(
			array(
				'key'             => 'wave',
				'label'           => 'Wave',
				'instructions'    => self::instruction( 'wave' ),
				'account'         => self::ACCOUNTS['wave'],
				// Each mobile money payment carries its transaction number, to check it against the statement (R3-T3).
				'reference'       => 'required',
				'reference_label' => __( 'Transaction ID', 'radius-hotel-booking-residencetata' ),
				'enabled'         => true,
			),
			array(
				'key'             => 'orange_money',
				'label'           => 'Orange Money',
				'short'           => 'OM',
				'instructions'    => self::instruction( 'orange_money' ),
				'account'         => self::ACCOUNTS['orange_money'],
				// Each mobile money payment carries its transaction number, to check it against the statement (R3-T3).
				'reference'       => 'required',
				'reference_label' => __( 'Transaction ID', 'radius-hotel-booking-residencetata' ),
				'enabled'         => true,
			),
		);
		array_splice( $methods, $methods ? 1 : 0, 0, $local );
		return $methods;
	}

	/**
	 * `rtbp_phone_to_e164`: Ivorian numbers, written with +225 / 00225, as
	 * 225 + 10 digits without the plus, or without a code when the default
	 * country is Côte d'Ivoire. Other numbers are left to the free rules.
	 *
	 * @param string|false|null $e164    Null, or what an earlier filter decided.
	 * @param string            $raw     As typed.
	 * @param string            $default The default calling code.
	 * @return string|false|null
	 */
	public static function phone( $e164, $raw, $default ) {
		if ( null !== $e164 ) {
			return $e164;
		}
		$raw     = trim( (string) $raw );
		$compact = preg_replace( '/[\s().-]+/', '', $raw );
		$digits  = preg_replace( '/\D+/', '', $raw );

		if ( 0 === strpos( $raw, '+' ) || 0 === strpos( $compact, '00' ) ) {
			if ( 0 === strpos( $compact, '00' ) ) {
				$digits = substr( $digits, 2 );
			}
			if ( 0 !== strpos( $digits, self::CODE ) ) {
				return null; // Another country.
			}
			$national = self::national( substr( $digits, 3 ) );
			return null === $national ? false : '+' . self::CODE . $national;
		}

		if ( self::CODE !== (string) $default ) {
			return null;
		}
		// "225 07 07 12 34 56" typed without the plus.
		if ( 13 === strlen( $digits ) && 0 === strpos( $digits, self::CODE ) ) {
			$digits = substr( $digits, 3 );
		}
		$national = self::national( $digits );
		return null === $national ? false : '+' . self::CODE . $national;
	}

	/**
	 * A 10-digit Ivorian national number from 10 or 8 digits, or null.
	 *
	 * @param string $digits National digits.
	 * @return string|null
	 */
	private static function national( string $digits ): ?string {
		if ( 10 === strlen( $digits ) ) {
			return in_array( substr( $digits, 0, 2 ), array( '01', '05', '07', '21', '25', '27' ), true ) ? $digits : null;
		}
		if ( 8 === strlen( $digits ) ) {
			$first = (int) $digits[0];
			if ( 2 === $first || 3 === $first ) {
				return null; // An old fixed number: its new prefix is not guessed.
			}
			$second = (int) $digits[1];
			$prefix = $second <= 3 ? '01' : ( $second <= 6 ? '05' : '07' );
			return $prefix . $digits;
		}
		return null;
	}
}
