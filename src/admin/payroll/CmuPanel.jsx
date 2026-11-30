/**
 * The employee's CMU on the staff Pay tab (Pro's `rtbp.staff.pay.panels`):
 * an amount a month that replaces the hotel-wide CMU (Settings → Côte
 * d'Ivoire payroll → Social contributions) on this employee's payslips.
 * Empty = the hotel amount; 0 = no CMU. Read with `page.payroll`, saved with
 * `payroll.pay_profile` (the server checks both).
 */
import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { __, sprintf } from '@wordpress/i18n';
import { Button, Field, Input, Panel, Skeleton } from '@rtbp/ui';
import { api, format, toast, toastError } from '@rtbp/lib';

/**
 * @param {Object}  props          Props.
 * @param {Object}  props.employee The employee (`id`).
 * @param {boolean} props.canEdit  `payroll.pay_profile` is not locked.
 * @return {JSX.Element} Panel.
 */
export default function CmuPanel( { employee, canEdit } ) {
	const key = [ 'tata', 'cmu', employee.id ];
	const client = useQueryClient();
	const query = useQuery( {
		queryKey: key,
		queryFn: () =>
			api
				.get( `tata/employees/${ employee.id }/cmu` )
				.then( ( r ) => r.data ),
	} );
	const [ value, setValue ] = useState( '' );
	const [ error, setError ] = useState( '' );
	const saved = query.data?.amount ?? '';
	useEffect( () => {
		setValue( saved );
	}, [ saved ] );

	const save = useMutation( {
		mutationFn: ( amount ) =>
			api
				.put( `tata/employees/${ employee.id }/cmu`, { amount } )
				.then( ( r ) => r ),
		onSuccess: ( r ) => {
			setError( '' );
			client.setQueryData( key, r.data );
			toast.success(
				r.message ||
					__( 'CMU saved.', 'radius-hotel-booking-residencetata' )
			);
		},
		onError: ( e ) => {
			// The field error is `{ first_message, messages }` (or a plain string).
			const field = e?.errors?.amount;
			setError(
				'string' === typeof field
					? field
					: field?.first_message || field?.messages?.[ 0 ] || ''
			);
			toastError( e );
		},
	} );

	const hotel = query.data?.default;
	const money = ( amount ) =>
		format?.formatMoney ? format.formatMoney( amount ) : String( amount );
	const help =
		null !== hotel && undefined !== hotel
			? sprintf(
					/* translators: %s: the hotel's CMU amount, e.g. 1 000 CFA. */
					__(
						'Taken from pay each month. Leave it empty to use the hotel amount (%s); type 0 for no CMU.',
						'radius-hotel-booking-residencetata'
					),
					money( hotel )
			  )
			: __(
					'Taken from pay each month. Leave it empty for no CMU (the hotel has no CMU amount in Settings).',
					'radius-hotel-booking-residencetata'
			  );
	const dirty = String( value ) !== String( saved );

	return (
		<Panel
			title={ __( 'CMU', 'radius-hotel-booking-residencetata' ) }
			description={ __(
				'Universal health cover (Couverture Maladie Universelle): this employee’s own amount, for example with a spouse or children covered.',
				'radius-hotel-booking-residencetata'
			) }
		>
			{ query.isPending ? (
				<Skeleton className="h-11 w-60" />
			) : (
				<form
					className="flex flex-wrap items-end gap-3"
					onSubmit={ ( event ) => {
						event.preventDefault();
						if ( canEdit && dirty ) {
							save.mutate( value );
						}
					} }
				>
					<Field
						label={ __(
							'Amount a month',
							'radius-hotel-booking-residencetata'
						) }
						description={ help }
						error={ error }
						className="min-w-0 flex-1"
					>
						<Input
							type="number"
							inputMode="decimal"
							min="0"
							step="any"
							className="w-48 tabular-nums"
							placeholder={
								null !== hotel && undefined !== hotel
									? money( hotel )
									: ''
							}
							value={ value }
							disabled={ ! canEdit }
							onChange={ ( event ) =>
								setValue( event.target.value )
							}
						/>
					</Field>
					{ canEdit ? (
						<div className="flex items-center gap-2 pb-6">
							{ '' !== saved ? (
								<Button
									type="button"
									variant="ghost"
									disabled={ save.isPending }
									onClick={ () => save.mutate( '' ) }
								>
									{ __(
										'Use hotel amount',
										'radius-hotel-booking-residencetata'
									) }
								</Button>
							) : null }
							<Button
								type="submit"
								disabled={ ! dirty || save.isPending }
							>
								{ __(
									'Save',
									'radius-hotel-booking-residencetata'
								) }
							</Button>
						</div>
					) : null }
				</form>
			) }
		</Panel>
	);
}
