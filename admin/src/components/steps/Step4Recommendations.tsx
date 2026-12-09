import { useState, type Dispatch } from 'react';

import {
  disconnectEngine,
  pingEngine,
  setupExchange,
  type SetupExchangeFailure,
  type SetupExchangeSuccess,
} from '../../api/recEngine';
import { cancelBackfill } from '../../api/backfill';
import { type WizardAction, type WizardState } from '../../state/types';
import { Banner, Button, Card, Input, Label, Toggle } from '../primitives';
import { BackfillPanel } from '../BackfillPanel';
import { bannerBoot, CampaignIntelligenceBanner, campaignIntelligenceBannerVariant } from '../banners';
import { OpenConsoleButton } from './OpenConsoleButton';
import { __, sprintf } from '@admin/lib/i18n';

export interface Step4RecommendationsProps {
  state: WizardState;
  dispatch: Dispatch<WizardAction>;
  inSettings?: boolean;
  /** Settings only: shows the Smaily connection tab (the wizard goes to step 1). */
  onShowSmailyConnection?: () => void;
}

/**
 * Step 4 — Recommendations engine.
 *
 * Two-state UI driven by state.recEngineConnection:
 *
 *   not-connected  → SetupCard: paste setup URL, Connect button.
 *                    Talks to /rec-engine/setup-exchange which does
 *                    the one-time token round-trip server-side and
 *                    stores the encrypted api_key in wp_options.
 *
 *   connected (4a) → TenantHeader (✓ Connected as <name>) + Test
 *                    connection + Disconnect, then the data-sync
 *                    feature toggles (orders / customers / products
 *                    / cart events / browse). Toggles only render
 *                    once connected — Step-4-inside progressive
 *                    disclosure mirrors the 2.I tab-lock pattern.
 *
 * Step 4 is optional. Continue can advance even when not connected
 * (Wizard.tsx canAdvance returns true for steps other than 1 + 6).
 */
export function Step4Recommendations({
  state,
  dispatch,
  inSettings = false,
  onShowSmailyConnection,
}: Step4RecommendationsProps): React.JSX.Element {
  const isConnected = state.recEngineConnection.kind === 'success';
  // Set by this page's own Connect (PRO-3743, CON-247): the exchange answers
  // whether it queued the catalog import — the first of the imports that run
  // one after another — and only then is the hold-back notice shown, with the
  // import's start delay; null while no import was started.
  const [catalogImportDelay, setCatalogImportDelay] = useState<number | null>(null);
  // The invitation or upsell banner (CON-350) — on the wizard step and the
  // Settings tab alike, and never closable here.
  const banners = bannerBoot();
  const bannerVariant = campaignIntelligenceBannerVariant(state, banners);
  // A setup exchange connected the store — from the field below or from
  // "Try Intelligence free" (CON-175): the connected view follows, with the
  // imports notice when the exchange started the catalog import.
  const handleExchangeSuccess = (response: SetupExchangeSuccess): void => {
    setCatalogImportDelay(response.catalogImport === 'started' ? response.catalogImportDelaySeconds : null);
    dispatch({ type: 'TEST_REC_ENGINE_CONNECTION_SUCCESS', payload: { message: response.tenantName } });
  };

  return (
    <div className="space-y-6">
      {!inSettings && (
        <div>
          <p className="text-sm font-medium uppercase tracking-wide text-text-tertiary">
            {__('Step 4 of 6', 'smaily-connect')}
          </p>
          <h2 className="mt-1 text-2xl font-semibold text-text-primary">
            {__('Campaign Intelligence', 'smaily-connect')}
          </h2>
        </div>
      )}

      {bannerVariant !== null && (
        <CampaignIntelligenceBanner
          variant={bannerVariant}
          smailyLoginUrl={banners.smailyLoginUrl}
          onConnected={handleExchangeSuccess}
          onShowSmailyConnection={
            inSettings
              ? onShowSmailyConnection
              : () => dispatch({ type: 'WIZARD_GO_TO_STEP', payload: { step: 1 } })
          }
        />
      )}

      {/* Wizard-only pointer back to Step 3 (T2.2): the engine-run
          automations section lives under the WooCommerce automations,
          which the merchant walked past BEFORE connecting the engine
          here — so a successful connection offers the way back. Uses
          the existing WIZARD_GO_TO_STEP navigation. */}
      {!inSettings && isConnected && (
        <Banner
          tone="success"
          title={__('Engine connected — now wire up the Campaign Intelligence automation workflows', 'smaily-connect')}
          actions={
            <Button
              variant="secondary"
              size="sm"
              type="button"
              onClick={() => dispatch({ type: 'WIZARD_GO_TO_STEP', payload: { step: 3 } })}
            >
              {__('Back to Step 3', 'smaily-connect')}
            </Button>
          }
        >
          {__(
            'Replenishment and win-back automations are configured in Step 3 (Automated letters), below the store-run triggers.',
            'smaily-connect',
          )}
        </Banner>
      )}

      {isConnected ? (
        <ConnectedView
          state={state}
          dispatch={dispatch}
          catalogImportDelay={catalogImportDelay}
          inSettings={inSettings}
        />
      ) : (
        <SetupCard dispatch={dispatch} onConnected={handleExchangeSuccess} />
      )}
    </div>
  );
}

function SetupCard({
  dispatch,
  onConnected,
}: {
  dispatch: Dispatch<WizardAction>;
  /** The exchange connected the store. */
  onConnected: (response: SetupExchangeSuccess) => void;
}): React.JSX.Element {
  const [setupUrl, setSetupUrl] = useState('');
  const [status, setStatus] = useState<'idle' | 'pending' | 'error'>('idle');
  const [error, setError] = useState<SetupExchangeFailure | null>(null);

  const handleConnect = async (): Promise<void> => {
    if (setupUrl.trim() === '') {
      return;
    }
    setStatus('pending');
    setError(null);
    dispatch({ type: 'TEST_REC_ENGINE_CONNECTION_START' });

    const response = await setupExchange({ setupUrl: setupUrl.trim() });

    if (response.connected) {
      onConnected(response);
      setStatus('idle');
      // Wipe the local input so the (one-time-used) token doesn't
      // sit in the DOM after success.
      setSetupUrl('');
      return;
    }

    setStatus('error');
    setError(response);
    dispatch({
      type: 'TEST_REC_ENGINE_CONNECTION_FAILURE',
      payload: { error: response.message },
    });
  };

  return (
    <Card title={__('Connect Smaily Campaign Intelligence', 'smaily-connect')}>
      <p className="text-sm text-text-secondary">
        {__(
          'Copy the Campaign Intelligence connection URL in the following field and click on Connect to activate the connection.',
          'smaily-connect',
        )}
      </p>

      <div className="mt-4 space-y-2">
        <Label htmlFor="rec-engine-setup-url" required>
          {__('Setup URL', 'smaily-connect')}
        </Label>
        <Input
          id="rec-engine-setup-url"
          value={setupUrl}
          onChange={(e) => {
            setSetupUrl(e.target.value);
            if (status === 'error') {
              setStatus('idle');
              setError(null);
            }
          }}
          placeholder="https://intelligence.smaily.com/setup/..."
          autoComplete="off"
        />
      </div>

      <div className="mt-5 flex items-center gap-3">
        <Button
          variant="primary"
          type="button"
          onClick={() => void handleConnect()}
          loading={status === 'pending'}
          disabled={setupUrl.trim() === ''}
        >
          {__('Connect', 'smaily-connect')}
        </Button>
      </div>

      {error !== null && (
        <Banner tone="danger" className="mt-4" title={errorTitle(error)}>
          {error.message}
          {error.error === 'token_expired_or_used' && error.regenerateUrl !== undefined && error.regenerateUrl !== '' && (
            <>
              {' '}
              <a
                href={error.regenerateUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="underline"
              >
                {__('Regenerate the link', 'smaily-connect')}
              </a>
              .
            </>
          )}
        </Banner>
      )}
    </Card>
  );
}

function ConnectedView({
  state,
  dispatch,
  catalogImportDelay,
  inSettings,
}: {
  state: WizardState;
  dispatch: Dispatch<WizardAction>;
  catalogImportDelay: number | null;
  inSettings: boolean;
}): React.JSX.Element {
  type FeatureKey = keyof WizardState['recEngineFeatures'];

  // Bumped after a hold-back so the Products panel remounts and reads the
  // cancelled state at once, instead of waiting for its next status poll.
  const [productsPanelKey, setProductsPanelKey] = useState(0);

  const tenantName =
    state.recEngineConnection.kind === 'success'
      ? state.recEngineConnection.message ?? __('Smaily Campaign Intelligence', 'smaily-connect')
      : __('Smaily Campaign Intelligence', 'smaily-connect');

  const [pingStatus, setPingStatus] = useState<'idle' | 'pending' | 'success' | 'error'>('idle');
  const [pingMessage, setPingMessage] = useState<string>('');

  const handlePing = async (): Promise<void> => {
    setPingStatus('pending');
    setPingMessage('');
    const result = await pingEngine();
    if (result.ok) {
      setPingStatus('success');
      setPingMessage(
        sprintf(
          /* translators: 1: engine version, 2: tenant status. */
          __('Engine v%1$s responded — tenant status: %2$s.', 'smaily-connect'),
          result.engineVersion,
          result.tenantStatus || __('active', 'smaily-connect'),
        ),
      );
    } else {
      setPingStatus('error');
      setPingMessage(result.message);
    }
  };

  const handleDisconnect = async (): Promise<void> => {
    const confirmed = window.confirm(
      __(
        'Disconnect Smaily Campaign Intelligence? The plugin stops syncing data and tells Campaign Intelligence that this connection ends. If your store has no other connection, Campaign Intelligence pauses it: no recommendations and none of its automated emails until you connect again. Your data is kept.',
        'smaily-connect',
      ),
    );
    if (!confirmed) {
      return;
    }
    await disconnectEngine();
    dispatch({
      type: 'TEST_REC_ENGINE_CONNECTION_FAILURE',
      payload: { error: __('Disconnected.', 'smaily-connect') },
    });
    // FAILURE reset is the cleanest existing action; the UI immediately
    // collapses to the SetupCard since recEngineConnection.kind !== 'success'.
    // (We deliberately don't add a dedicated DISCONNECT action — the
    // existing reducer surface handles the state transition.)
  };

  const toggle = (feature: FeatureKey) => (e: React.ChangeEvent<HTMLInputElement>): void => {
    dispatch({
      type: 'SET_REC_ENGINE_FEATURE',
      payload: { feature, enabled: e.target.checked },
    });
  };

  return (
    <>
      <Card title={__('Engine connection', 'smaily-connect')}>
        <div className="flex items-center justify-between gap-4">
          {state.recEngineRefused ? (
            // The engine refused this account outright (contract §2
            // `403 tenant_inactive`). The credentials are still stored and
            // valid, so this is not a "reconnect" situation — only Smaily can
            // reactivate the account. Say that, and name the one path that
            // does work afterwards, rather than offering a button that cannot
            // help.
            <Banner tone="danger" className="flex-1">
              <span className="font-medium">
                {__('Account deactivated', 'smaily-connect')}
              </span>{' '}
              {__(
                'Your Smaily Campaign Intelligence account has been deactivated, so syncing has stopped. Contact Smaily to reactivate it. Once it is active again, disconnect here and connect it with a new setup link.',
                'smaily-connect',
              )}
            </Banner>
          ) : (
            <Banner tone="success" className="flex-1">
              <span className="font-medium">✓ {__('Connected', 'smaily-connect')}</span>{' '}
              {__('as', 'smaily-connect')}{' '}
              <span className="font-mono">{tenantName}</span>
            </Banner>
          )}
          <div className="flex shrink-0 gap-2">
            <Button
              variant="secondary"
              type="button"
              onClick={() => void handlePing()}
              loading={pingStatus === 'pending'}
            >
              {__('Test connection', 'smaily-connect')}
            </Button>
            <Button variant="ghost" type="button" onClick={() => void handleDisconnect()}>
              {__('Disconnect', 'smaily-connect')}
            </Button>
          </div>
        </div>
        {pingStatus !== 'idle' && pingMessage !== '' && (
          <Banner
            tone={pingStatus === 'success' ? 'success' : 'danger'}
            className="mt-4"
          >
            {pingMessage}
          </Banner>
        )}
        {/* CON-228: Settings only, and only while connected (this view is
            the connected one). The page itself needs manage_options, and
            the route checks it again with the session and the nonce. */}
        {inSettings && (
          <div className="mt-4">
            <OpenConsoleButton />
          </div>
        )}
      </Card>

      {catalogImportDelay !== null && (
        <ImportsNotice
          delaySeconds={catalogImportDelay}
          onHeldBack={() => setProductsPanelKey((key) => key + 1)}
        />
      )}

      {inSettings && <StorefrontRecommendationsHint docsUrl={state.env.docsUrl ?? ''} />}

      <Card
        title={__('Data synchronisation', 'smaily-connect')}
        description={__(
          'While connected, the engine learns from your joined order, customer, and product data — all three sync automatically.',
          'smaily-connect',
        )}
      >
        <p className="text-sm text-text-secondary">
          {__(
            "Syncing starts as soon as you connect and runs in the background — there's nothing to switch on per data type. Use",
            'smaily-connect',
          )}{' '}
          <span className="font-medium">{__('Import existing data', 'smaily-connect')}</span>{' '}
          {__(
            "below to seed history into the engine; future changes sync on their own. Browsing telemetry is the one exception — it's opt-in and configured separately below.",
            'smaily-connect',
          )}
        </p>
      </Card>

      <Card
        title={__('Import existing data', 'smaily-connect')}
        description={__(
          'When you connect Campaign Intelligence, the imports start on their own, one after another: products, then customers, then orders, so recommendations have history to learn from. Import now runs one import again, and only that one. Imports run in the background in batches, and future changes sync on their own.',
          'smaily-connect',
        )}
      >
        <div className="space-y-3">
          <BackfillPanel
            key={`products-${productsPanelKey}`}
            jobType="products"
            label={__('Products', 'smaily-connect')}
            recordCount={state.env.storeTotals.products}
            countNote={
              state.env.detectedLanguages.length > 1
                ? sprintf(
                    /* translators: %d: number of detected languages. */
                    __(
                      'Counts one entry per language (%d detected). Translations are merged into a single product during import, so the synced total will be lower.',
                      'smaily-connect',
                    ),
                    state.env.detectedLanguages.length,
                  )
                : undefined
            }
          />
          <BackfillPanel
            jobType="customers"
            label={__('Customers', 'smaily-connect')}
            recordCount={state.env.storeTotals.engineCustomers}
          />
          <BackfillPanel
            jobType="orders"
            label={__('Orders', 'smaily-connect')}
            recordCount={state.env.storeTotals.orders}
          />
        </div>
      </Card>

      <Card
        title={__('Browsing telemetry', 'smaily-connect')}
        description={__(
          "Tracks product / category views to power 'similar products' recommendations.",
          'smaily-connect',
        )}
      >
        <Toggle
          name="rec-track-browsing"
          checked={state.recEngineFeatures.trackBrowsing}
          onChange={toggle('trackBrowsing')}
          label={__('Track browsing behaviour', 'smaily-connect')}
          description={__(
            'Requires marketing consent (WP Consent API / Cookiebot / Complianz / CookieYes).',
            'smaily-connect',
          )}
        />
        {/* Where the browse tracker's consent comes from (PRO-3673). */}
        <p className="mt-3 text-sm text-text-secondary">
          {state.env.consentApiPresent ? (
            __(
              "Consent comes from your consent banner through the WP Consent API: browse events are sent only for visitors who said yes to marketing in that banner.",
              'smaily-connect',
            )
          ) : (
            <>
              {__(
                'Browse tracking sends nothing until a consent banner is connected to the WP Consent API.',
                'smaily-connect',
              )}{' '}
              <a
                href="https://wordpress.org/plugins/wp-consent-api/"
                target="_blank"
                rel="noopener noreferrer"
                className="underline"
              >
                {__('Get the WP Consent API plugin', 'smaily-connect')}
              </a>
            </>
          )}
        </p>
        {state.recEngineFeatures.trackBrowsing && (
          <Banner tone="warning" className="mt-4">
            {__(
              "Browsing telemetry only fires when the visitor has granted marketing consent. If your site doesn't have a consent banner installed, the beacon won't collect events.",
              'smaily-connect',
            )}
          </Banner>
        )}
      </Card>

      {/* "Notify me when it's back" (CON-360) — off until the merchant switches it on. */}
      <Card
        title={__("\"Notify me when it's back\" button", 'smaily-connect')}
        description={__(
          'A shopper asks on the page of an out-of-stock product to be told when it is back. Campaign Intelligence sends one email with your back-in-stock automation when the product is back in stock.',
          'smaily-connect',
        )}
      >
        <Toggle
          name="rec-stock-alerts"
          checked={state.recEngineFeatures.stockAlerts}
          onChange={toggle('stockAlerts')}
          label={__('Show the button on out-of-stock products', 'smaily-connect')}
          description={__(
            'Shoppers see it only while your back-in-stock email is live in Campaign Intelligence. Edit its texts in WooCommerce → Settings → Products → Inventory.',
            'smaily-connect',
          )}
        />
      </Card>
    </>
  );
}

const RECOMMENDATIONS_SHORTCODE = '[smaily_recommendations]';

/**
 * Where the storefront recommendations come from (CON-347): the Smaily
 * Recommendations block and its shortcode are otherwise mentioned only in the
 * online guide. The shortcode stays inside the one translatable sentence and is
 * shown as code wherever it appears in the translation.
 */
function StorefrontRecommendationsHint({ docsUrl }: { docsUrl: string }): React.JSX.Element {
  const parts = __(
    'Add the Smaily Recommendations block to a page or post (in the block editor, search for "Smaily"), or put the shortcode [smaily_recommendations] where your page builder accepts shortcodes. Shoppers who accept marketing cookies see the products Smaily recommends to them.',
    'smaily-connect',
  ).split(RECOMMENDATIONS_SHORTCODE);

  return (
    <Card title={__('Show recommendations in your store', 'smaily-connect')}>
      <p className="text-sm text-text-secondary">
        {parts.map((part, index) => (
          <span key={index}>
            {index > 0 && <code className="font-mono">{RECOMMENDATIONS_SHORTCODE}</code>}
            {part}
          </span>
        ))}
        {docsUrl !== '' && (
          <>
            {' '}
            <a
              href={`${docsUrl}#set-recommendations`}
              target="_blank"
              rel="noopener noreferrer"
              className="underline"
            >
              {__('How to add it →', 'smaily-connect')}
            </a>
          </>
        )}
      </p>
    </Card>
  );
}

/**
 * Connecting started the imports, one after another: the catalog, then the
 * customers, then the orders (PRO-3743, CON-247). The catalog's first batch
 * waits a few minutes, so the merchant can hold them back here before anything
 * is sent — Hold back is the existing products import cancel, and a cancel
 * also ends the sequence, so the customers and orders imports do not start.
 * After that each card's "Import now" starts its own import, as it always has.
 */
function ImportsNotice({
  delaySeconds,
  onHeldBack,
}: {
  delaySeconds: number;
  onHeldBack: () => void;
}): React.JSX.Element {
  const [status, setStatus] = useState<'started' | 'pending' | 'held'>('started');
  const [error, setError] = useState<string>('');

  const handleHoldBack = async (): Promise<void> => {
    setStatus('pending');
    setError('');
    try {
      await cancelBackfill('products');
      setStatus('held');
      onHeldBack();
    } catch (err) {
      setStatus('started');
      setError(err instanceof Error ? err.message : __('Network error', 'smaily-connect'));
    }
  };

  if (status === 'held') {
    return (
      <Banner tone="info" title={__('Imports held back', 'smaily-connect')}>
        {__(
          'The imports are cancelled. Start each one any time with its Import now below.',
          'smaily-connect',
        )}
      </Banner>
    );
  }

  return (
    <Banner
      tone="info"
      title={__('Imports started', 'smaily-connect')}
      actions={
        <Button
          variant="secondary"
          size="sm"
          type="button"
          onClick={() => void handleHoldBack()}
          loading={status === 'pending'}
        >
          {__('Hold back', 'smaily-connect')}
        </Button>
      }
    >
      {sprintf(
        /* translators: %d: minutes until the catalog import starts. */
        __(
          'Your product catalog, then your customers, then your orders go to Campaign Intelligence once, one after another, in the background. The first products go out in about %d minutes. To hold the imports back, press Hold back before then: nothing is sent, and you can start each import later with its Import now below.',
          'smaily-connect',
        ),
        Math.max(1, Math.round(delaySeconds / 60)),
      )}
      {error !== '' && (
        <span className="mt-1 block text-danger-fg">
          {sprintf(
            /* translators: %s: error message. */
            __("Couldn't hold back the import: %s", 'smaily-connect'),
            error,
          )}
        </span>
      )}
    </Banner>
  );
}

function errorTitle(failure: SetupExchangeFailure): string {
  switch (failure.error) {
    case 'invalid_setup_url':
      return __('Setup URL not recognised', 'smaily-connect');
    case 'token_expired_or_used':
      return __('Setup link already used', 'smaily-connect');
    case 'token_not_found':
      return __('Setup link not found', 'smaily-connect');
    case 'smaily_account_mismatch':
      return __('Setup link for another Smaily account', 'smaily-connect');
    case 'engine_unreachable':
    default:
      return __('Engine unreachable', 'smaily-connect');
  }
}
