<?php
/**
 * An employee's CMU amount API.
 *
 * @package RadiusTheme\RadiusHotelBookingTata\Payroll
 */

namespace RadiusTheme\RadiusHotelBookingTata\Payroll;

use RadiusTheme\RadiusHotelBooking\Core\Api\ApiResponse;
use RadiusTheme\RadiusHotelBooking\Exceptions\DomainException;
use RadiusTheme\RadiusHotelBookingPro\Access\GuardsRequests;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * `GET tata/employees/{id}/cmu` (`page.payroll`, like the Pay tab) and
 * `PUT tata/employees/{id}/cmu` `{ amount: number|'' }` (`payroll.pay_profile`,
 * like the employee's deductions). Registered only when Pro's GuardsRequests
 * exists (EmployeeCmu::register()).
 */
class CmuController {

	use GuardsRequests;

	/**
	 * `rtbp_register_addon_routes`.
	 *
	 * @param object $router The free router.
	 * @return void
	 */
	public static function routes( $router ): void {
		$router->get( 'tata/employees/(?P<id>\d+)/cmu', array( self::class, 'show' ) );
		$router->put( 'tata/employees/(?P<id>\d+)/cmu', array( self::class, 'update' ) );
	}

	/**
	 * GET: `{ amount: string|null, default: string|null }`.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function show( WP_REST_Request $request ) {
		return $this->guard(
			$request,
			'page.payroll',
			function ( $request ) {
				try {
					$employee = self::employee( (int) $request->get_param( 'id' ) );
					return ApiResponse::success( self::payload( $employee['id'] ) )->send();
				} catch ( \Throwable $e ) {
					return ApiResponse::fromThrowable( $e )->send();
				}
			}
		);
	}

	/**
	 * PUT: an amount a month, or '' / null for the hotel-wide amount.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function update( WP_REST_Request $request ) {
		return $this->guard(
			$request,
			'payroll.pay_profile',
			function ( $request ) {
				try {
					$employee = self::employee( (int) $request->get_param( 'id' ) );
					$raw      = $request->get_param( 'amount' );
					$amount   = null;
					if ( null !== $raw && '' !== $raw ) {
						$amount = EmployeeCmu::normalize( $raw );
						if ( null === $amount ) {
							throw new DomainException(
								'invalid_cmu',
								// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- sent as JSON; React escapes it.
								__( 'Type an amount of 0 or more, or leave it empty for the hotel amount.', 'radius-hotel-booking-residencetata' ),
								422,
								// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- sent as JSON; React escapes it.
								array( 'amount' => __( 'Type an amount of 0 or more.', 'radius-hotel-booking-residencetata' ) )
							);
						}
					}

					$before = EmployeeCmu::get( $employee['id'] );
					if ( $before !== $amount ) {
						EmployeeCmu::set( $employee['id'], $amount );
						self::log( $employee, $before, $amount );
					}

					return ApiResponse::success( self::payload( $employee['id'] ), __( 'CMU saved.', 'radius-hotel-booking-residencetata' ) )->send();
				} catch ( \Throwable $e ) {
					return ApiResponse::fromThrowable( $e )->send();
				}
			}
		);
	}

	/**
	 * The employee's amount and the hotel-wide one.
	 *
	 * @param int $employee_id Pro employee id.
	 * @return array
	 */
	private static function payload( int $employee_id ): array {
		return array(
			'amount'  => EmployeeCmu::get( $employee_id ),
			'default' => EmployeeCmu::hotelAmount(),
		);
	}

	/**
	 * The employee, or 404.
	 *
	 * @param int $employee_id Pro employee id.
	 * @return array `{ id, name }`.
	 * @throws DomainException When there is no such employee.
	 */
	private static function employee( int $employee_id ): array {
		$repo     = '\\RadiusTheme\\RadiusHotelBookingPro\\Staff\\EmployeeRepository';
		$employee = $employee_id > 0 && class_exists( $repo ) ? ( new $repo() )->find( $employee_id ) : null;
		if ( ! $employee ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- sent as JSON; React escapes it.
			throw DomainException::notFound( __( 'This employee does not exist.', 'radius-hotel-booking-residencetata' ) );
		}
		return array(
			'id'   => (int) $employee->id,
			'name' => method_exists( $employee, 'fullName' ) ? (string) $employee->fullName() : '#' . $employee_id,
		);
	}

	/**
	 * Record the change against the employee (Pro's activity log).
	 *
	 * @param array       $employee `{ id, name }`.
	 * @param string|null $before   Amount before (null: the hotel amount).
	 * @param string|null $after    Amount after.
	 * @return void
	 */
	private static function log( array $employee, ?string $before, ?string $after ): void {
		if ( ! function_exists( 'rtbp_activity' ) ) {
			return;
		}
		$hotel = __( 'Hotel amount', 'radius-hotel-booking-residencetata' );
		rtbp_activity(
			'payroll.pay_profile',
			array(
				'type'  => 'employee',
				'id'    => $employee['id'],
				'label' => $employee['name'],
			),
			array(
				'before'      => array( 'cmu' => $before ?? $hotel ),
				'after'       => array( 'cmu' => $after ?? $hotel ),
				/* translators: %s: employee name. */
				'description' => sprintf( __( 'Changed the CMU of %s', 'radius-hotel-booking-residencetata' ), $employee['name'] ),
			)
		);
	}
}
