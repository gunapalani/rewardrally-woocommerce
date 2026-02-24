/**
 * Admin Page - Main WooCommerce Admin Interface
 */
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { Dropdown } from '@wordpress/components';
import * as Woo from '@woocommerce/components';
import { Fragment } from '@wordpress/element';

import './index.scss';

const RewardrallyAdminPage = () => (
	<Fragment>
		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Search', 'rewardrally-woocommerce')}
			/>
			<Woo.Search
				type="products"
				placeholder="Search for something"
				selected={[]}
				onChange={(items) => setInlineSelect(items)}
				inlineTags
			/>
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Dropdown', 'rewardrally-woocommerce')}
			/>
			<Dropdown
				renderToggle={({ isOpen, onToggle }) => (
					<Woo.DropdownButton
						onClick={onToggle}
						isOpen={isOpen}
						labels={['Dropdown']}
					/>
				)}
				renderContent={() => <p>Dropdown content here</p>}
			/>
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Pill shaped container', 'rewardrally-woocommerce')}
			/>
			<Woo.Pill className={'pill'}>
				{__('Pill Shape Container', 'rewardrally-woocommerce')}
			</Woo.Pill>
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Spinner', 'rewardrally-woocommerce')}
			/>
			<Woo.H>I am a spinner!</Woo.H>
			<Woo.Spinner />
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Datepicker', 'rewardrally-woocommerce')}
			/>
			<Woo.DatePicker
				text={__('I am a datepicker!', 'rewardrally-woocommerce')}
				dateFormat={'MM/DD/YYYY'}
			/>
		</Woo.Section>
	</Fragment>
);

addFilter(
	'woocommerce_admin_pages_list',
	'rewardrally-woocommerce',
	(pages) => {
		pages.push({
			container: RewardrallyAdminPage,
			path: '/rewardrally-woocommerce',
			breadcrumbs: [
				__('Rewardrally Woocommerce', 'rewardrally-woocommerce'),
			],
			navArgs: {
				id: 'rewardrally_woocommerce',
			},
		});

		return pages;
	}
);
