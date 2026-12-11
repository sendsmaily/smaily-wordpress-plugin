import { __ } from '@admin/lib/i18n';
import { SMAILY_MCP_URL } from '@admin/lib/links';
import { PromoBanner, promoCtaClass, promoLinkClass } from './PromoBanner';

/**
 * The invitation to connect an AI assistant to Smaily (CON-389), on top of
 * the plugin's own Dashboard while a Smaily account is connected. Both
 * buttons only open the Smaily MCP's introduction page or close the banner:
 * the person signs in there with Google, so the store sends nothing.
 * "Connect" and "Not now" close it for the signed-in user for good
 * (`onClose`); the "AI assistant" menu item stays.
 */
export function McpInvitationBanner({ onClose }: { onClose: () => void }): React.JSX.Element {
  return (
    <PromoBanner
      logo="smaily"
      label={__('AI assistant', 'smaily-connect')}
      title={__('Ask your AI assistant how your shop and campaigns are doing', 'smaily-connect')}
      body={__(
        'Connect it to the Smaily MCP by signing in with Google. It reads your figures and changes nothing in your shop.',
        'smaily-connect',
      )}
      actions={
        <>
          <a
            href={SMAILY_MCP_URL}
            target="_blank"
            rel="noopener noreferrer"
            className={promoCtaClass}
            // Close after the click: a link taken out of the page before
            // the browser follows it opens nothing.
            onClick={() => window.setTimeout(onClose, 0)}
          >
            {__('Connect', 'smaily-connect')}
          </a>
          <button type="button" onClick={onClose} className={promoLinkClass}>
            {__('Not now', 'smaily-connect')}
          </button>
        </>
      }
    />
  );
}
