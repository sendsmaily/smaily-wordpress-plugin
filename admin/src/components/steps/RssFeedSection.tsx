import { useRef, useState } from 'react';

import { type RssFeedBootData } from '../../state/types';
import { buildRssFeedUrl } from '../../utils/rss-feed-url';
import { Button, Card, Input, Label, NumberInput, Select, type SelectOption } from '../primitives';
import { __ } from '@admin/lib/i18n';

export interface RssFeedSectionProps {
  rss: RssFeedBootData;
}

/**
 * Product RSS feed URL builder — renders under the integration cards on
 * Step 5 / the Integrations tab.
 *
 * Purely client-side: the feed endpoint reads every parameter from the
 * URL's query string, so the generated URL IS the configuration and
 * nothing here persists (which is also why this section lives on the
 * save-footer-less Integrations tab without special-casing). Field
 * prefill comes from the merchant's previously-saved legacy RSS options
 * via the boot payload, so a migrated store sees its old setup.
 *
 * Field set, ranges and defaults mirror the legacy RSS settings tab
 * (its options are the boot payload's prefill, EnvDetector::rss_snapshot()),
 * and the limit's maximum is the feed's (`rss.maxLimit` =
 * Rss::MAX_FEED_ITEMS, CON-345, raised from 100 to 250 by CON-526), so
 * the Limit field never shows more — a saved or typed larger limit shows
 * as the maximum (CON-348).
 */
function capLimit(value: string, max: number): string {
  return Number(value) > max ? String(max) : value;
}

export function RssFeedSection({ rss }: RssFeedSectionProps): React.JSX.Element {
  const [category, setCategory] = useState(rss.defaults.category);
  const [limit, setLimit] = useState(capLimit(String(rss.defaults.limit), rss.maxLimit));
  const [sortBy, setSortBy] = useState(rss.defaults.sortBy);
  const [order, setOrder] = useState(rss.defaults.order);
  const [taxRate, setTaxRate] = useState(String(rss.defaults.taxRate));
  const [copied, setCopied] = useState(false);
  const urlInputRef = useRef<HTMLInputElement>(null);

  const feedUrl = buildRssFeedUrl(rss.baseUrl, { category, limit, sortBy, order, taxRate });

  const handleCopy = (): void => {
    // navigator.clipboard needs a secure context — a plain-http wp-admin
    // (not unheard of on pilot/staging stores) doesn't have one. Fall
    // back to selecting the URL so a manual Ctrl+C still works.
    if (typeof navigator !== 'undefined' && navigator.clipboard !== undefined) {
      navigator.clipboard.writeText(feedUrl).then(
        () => {
          setCopied(true);
          setTimeout(() => setCopied(false), 2000);
        },
        () => urlInputRef.current?.select(),
      );
    } else {
      urlInputRef.current?.select();
    }
  };

  const categoryOptions: SelectOption[] = [
    { value: '', label: __('All', 'smaily-connect') },
    ...rss.categories.map((c) => ({ value: c.slug, label: c.name })),
  ];

  return (
    <Card
      title={__('Product RSS feed', 'smaily-connect')}
      description={__(
        "Import products directly into your Smaily template. Paste this RSS feed to the template editor's RSS feed element and select products for import. The settings below only generate the URL — nothing is saved here.",
        'smaily-connect',
      )}
    >
      <div className="grid gap-4 md:grid-cols-5">
        <div className="space-y-1.5">
          <Label htmlFor="smaily-rss-category">{__('Product category', 'smaily-connect')}</Label>
          <Select
            id="smaily-rss-category"
            options={categoryOptions}
            value={category}
            onChange={(e) => setCategory(e.target.value)}
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="smaily-rss-limit">{__('Limit', 'smaily-connect')}</Label>
          <NumberInput
            id="smaily-rss-limit"
            min={1}
            max={rss.maxLimit}
            value={limit}
            onChange={(e) => setLimit(capLimit(e.target.value, rss.maxLimit))}
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="smaily-rss-sort-field">{__('Sort by', 'smaily-connect')}</Label>
          <Select
            id="smaily-rss-sort-field"
            options={[
              { value: 'modified', label: __('Modified At', 'smaily-connect') },
              { value: 'date', label: __('Created At', 'smaily-connect') },
              { value: 'id', label: __('ID', 'smaily-connect') },
              { value: 'name', label: __('Name', 'smaily-connect') },
              { value: 'type', label: __('Type', 'smaily-connect') },
            ]}
            value={sortBy}
            onChange={(e) => setSortBy(e.target.value)}
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="smaily-rss-sort-order">{__('Order', 'smaily-connect')}</Label>
          <Select
            id="smaily-rss-sort-order"
            options={[
              { value: 'ASC', label: __('Ascending', 'smaily-connect') },
              { value: 'DESC', label: __('Descending', 'smaily-connect') },
            ]}
            value={order}
            onChange={(e) => setOrder(e.target.value)}
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="smaily-rss-tax-rate">{__('Tax rate', 'smaily-connect')}</Label>
          <NumberInput
            id="smaily-rss-tax-rate"
            min={0}
            step={0.01}
            unit="%"
            value={taxRate}
            onChange={(e) => setTaxRate(e.target.value)}
          />
        </div>
      </div>

      <div className="mt-4 space-y-1.5">
        <Label htmlFor="smaily-rss-feed-url">{__('Feed URL', 'smaily-connect')}</Label>
        <div className="flex items-center gap-2">
          <Input
            id="smaily-rss-feed-url"
            ref={urlInputRef}
            readOnly
            value={feedUrl}
            onFocus={(e) => e.target.select()}
            className="font-mono text-sm"
          />
          <Button type="button" variant="secondary" onClick={handleCopy}>
            {copied ? __('Copied ✓', 'smaily-connect') : __('Copy', 'smaily-connect')}
          </Button>
        </div>
      </div>
    </Card>
  );
}
