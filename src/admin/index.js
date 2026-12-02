/**
 * Residence TATA add-on admin entry.
 *
 * Loads after the free admin app and after Pro's bundle (see
 * includes/Assets/Assets.php), so `window.rtbp` and Pro's filters exist. Like
 * Pro, the add-on has no screens outside the free app: everything is added
 * through the `rtbp.*` filters (ADR-015).
 */
// First: sets where lazy chunks load from (see the file).
import './public-path';
import { lazy } from 'react';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { Banknote, DatabaseZap, UtensilsCrossed } from 'lucide-react';

/*
 * Screens and panels, made lazy once here: a filter callback may run on every
 * render (Pro's Pay tab reads its panels each time), and a `lazy()` made
 * inside it would be a new component each time, so React would load it again
 * and hide the screen behind its loading state on every keystroke or choice.
 */
const ImportScreen = lazy( () => import( './import/ImportScreen' ) );
const IvorianPayrollSection = lazy( () =>
	import( './payroll/IvorianPayrollSection' )
);
const TaxInfoTab = lazy( () => import( './payroll/TaxInfoTab' ) );
const CmuPanel = lazy( () => import( './payroll/CmuPanel' ) );
const RuntimeCheck = lazy( () => import( './dev/RuntimeCheck' ) );

/*
 * "Social security" reads "CNPS" on the dashboard (Settings → General, the
 * staff file), as CnpsLabels does for the PHP strings. Free and Pro keep
 * their generic wording; these filters only rename it here.
 */
const CNPS_LABELS = {
	'Social security number': () =>
		__( 'CNPS number', 'radius-hotel-booking-residencetata' ),
	'Your employer registration with the social security office, printed on invoices and payslips.':
		() =>
			__(
				'Your employer number with the CNPS, printed on invoices and payslips.',
				'radius-hotel-booking-residencetata'
			),
};
[ 'radius-hotel-booking', 'radius-hotel-booking-pro' ].forEach( ( domain ) =>
	addFilter(
		`i18n.gettext_${ domain }`,
		'radius-hotel-booking-residencetata/cnps',
		( translation, text ) =>
			CNPS_LABELS[ text ] ? CNPS_LABELS[ text ]() : translation
	)
);

/*
 * M18: the legacy data import, administrators only (the server checks too).
 */
if ( window.rtbp_tata?.can_import ) {
	addFilter(
		'rtbp.admin.routes',
		'radius-hotel-booking-residencetata/import',
		( routes ) => [
			...routes,
			{
				path: '/tata/import',
				group: 'system',
				label: __(
					'Data import',
					'radius-hotel-booking-residencetata'
				),
				description: __(
					'Bring the data across from the old hotel plugins',
					'radius-hotel-booking-residencetata'
				),
				icon: DatabaseZap,
				element: ImportScreen,
			},
		]
	);
}

/*
 * M15: Côte d'Ivoire payroll — the DGI tax figures the Ivorian calculator
 * uses (saved with `payroll.tax_settings`); its CNPS contributions are Pro's
 * Settings → Payroll → Social contributions. Payroll itself is Pro's.
 */
if ( window.rtbp_tata?.ivorian_payroll ) {
	addFilter(
		'rtbp.settings.sections',
		'radius-hotel-booking-residencetata/payroll',
		( sections ) => [
			...sections,
			{
				key: 'tata_payroll',
				label: __(
					'Côte d’Ivoire payroll',
					'radius-hotel-booking-residencetata'
				),
				description: __(
					'IS, CN and IGR rates and scales',
					'radius-hotel-booking-residencetata'
				),
				icon: Banknote,
				accessKey: 'payroll.tax_settings',
				Component: IvorianPayrollSection,
			},
		]
	);

	// Payroll → Tax info: the same figures, read only (as on the old dashboard).
	// Pro without the `rtbp.payroll.tabs` filter simply never calls this.
	addFilter(
		'rtbp.payroll.tabs',
		'radius-hotel-booking-residencetata/tax-info',
		( tabs ) => [
			...tabs,
			{
				key: 'tax-info',
				label: __( 'Tax info', 'radius-hotel-booking-residencetata' ),
				Component: TaxInfoTab,
			},
		]
	);

	// The sidebar's Payroll item gets a "Tax info" shortcut to that tab, after
	// Pro's own (filter priority 10 adds the item). Without Pro's Payroll item
	// nothing changes.
	addFilter(
		'rtbp.admin.routes',
		'radius-hotel-booking-residencetata/tax-info-link',
		( routes ) =>
			Array.isArray( routes )
				? routes.map( ( route ) =>
						'/payroll' === route?.path
							? {
									...route,
									subnav: [
										...( Array.isArray( route.subnav )
											? route.subnav
											: [] ),
										{
											path: '/payroll',
											search: { tab: 'tax-info' },
											label: __(
												'Tax info',
												'radius-hotel-booking-residencetata'
											),
										},
									],
							  }
							: route
				  )
				: routes,
		20
	);

	// Staff → Pay tab: the employee's own CMU amount (replaces the hotel-wide one).
	// Pro without the `rtbp.staff.pay.panels` filter simply never calls this.
	addFilter(
		'rtbp.staff.pay.panels',
		'radius-hotel-booking-residencetata/cmu',
		( panels ) => [
			...panels,
			{
				key: 'tata-cmu',
				Component: CmuPanel,
			},
		]
	);
}

/*
 * Developer check that the client layer sits on top of free and Pro, only
 * where the free plugin shows its own UI kit (WP_DEBUG, administrators).
 */
if ( window.radius_hotel_booking_param?.dev_ui ) {
	addFilter(
		'rtbp.admin.routes',
		'radius-hotel-booking-residencetata/runtime-check',
		( routes ) => [
			...routes,
			{
				path: '/tata/runtime',
				hidden: true,
				label: 'Residence TATA runtime check',
				description:
					'The client add-on, loaded after free and Pro (WP_DEBUG only)',
				element: RuntimeCheck,
			},
		]
	);
}

/*
 * R1-T18: the Food Menu front-end dashboard, one click from the hotel's menu
 * ("Food Order and Inventory", as on the old dashboard). The PHP side sends
 * the URL only when Food Menu Pro is active and this user may open it; the
 * Food Menu dashboard links back (DashboardLinks).
 */
const foodMenuUrl = window.rtbp_tata?.food_menu_url || '';
if ( foodMenuUrl ) {
	addFilter(
		'rtbp.admin.routes',
		'radius-hotel-booking-residencetata/food-menu',
		( routes ) => [
			...routes,
			{
				path: '/food-menu',
				navOnly: true,
				href: foodMenuUrl,
				group: 'apps',
				label: __(
					'Food Order and Inventory',
					'radius-hotel-booking-residencetata'
				),
				icon: UtensilsCrossed,
			},
		]
	);
}
