import { __ } from '@admin/lib/i18n';

/**
 * Why a transactional email does not go out, worded for the merchant
 * (PRO-4091). The codes come from the server — the send gate's
 * TransactionalGate::REASON_*, TransactionalFlusher::REASON_NO_BILLING_EMAIL
 * and the follow-up email's and payment reminder's due-time reasons
 * (PRO-4095, CON-328) — plus `workflow_inactive`, which only this screen can tell (it holds the
 * Smaily workflow list). One wording for both places that show a reason:
 * the card's status line and the Event Log's skipped row. The Event Log
 * also shows a skipped abandoned-cart reminder's and first-order email's
 * reason through it (CON-196, CON-386), and `no_billing_email` on an order
 * Campaign Intelligence skipped (CON-330).
 */
export function transactionalReasonMessage(reason: string): string {
  switch (reason) {
    case 'switched_off':
      return __(
        'Transactional emails are switched off. Switch on “Send transactional emails” on the Connection tab.',
        'smaily-connect',
      );
    case 'trigger_off':
      return __('This email is switched off.', 'smaily-connect');
    case 'no_workflow':
      return __('No workflow is chosen for this email.', 'smaily-connect');
    case 'workflow_inactive':
      return __(
        'The chosen workflow is not active in Smaily. Activate it in Smaily or choose another workflow.',
        'smaily-connect',
      );
    case 'connection_incomplete':
      return __(
        'The transactional Smaily account is not fully connected. Check its subdomain, username and password on the Connection tab.',
        'smaily-connect',
      );
    case 'password_unreadable':
      return __(
        'The saved password of the transactional Smaily account can no longer be read. Re-enter the password on the Connection tab.',
        'smaily-connect',
      );
    case 'no_billing_email':
      return __('The order has no billing email address.', 'smaily-connect');
    case 'order_missing':
      return __('The order no longer exists.', 'smaily-connect');
    case 'order_closed':
      return __('The order was cancelled, refunded or failed before the follow-up email was due.', 'smaily-connect');
    case 'status_not_counting':
      return __(
        'When the wait ended, the order was no longer at a status ticked for the follow-up email.',
        'smaily-connect',
      );
    case 'payment_not_awaited':
      return __(
        'When the wait ended, the order no longer waited for payment — it was paid, put on hold, cancelled or is being processed.',
        'smaily-connect',
      );
    // An abandoned-cart reminder or first-order email the contact-sync mode
    // does not allow (AutomationConsent::REASON_*, CON-196, CON-386).
    case 'no_marketing_consent':
      return __(
        'The shopper has not subscribed to marketing emails, neither in the store nor in Smaily.',
        'smaily-connect',
      );
    case 'unsubscribed':
      return __('The shopper has unsubscribed from marketing emails in Smaily.', 'smaily-connect');
    // The store's own back-in-stock email (CON-515): AutomationConsent::
    // REASON_NOT_SUBSCRIBED and StockAlertEmail::REASON_*.
    case 'not_subscribed':
      return __(
        'Your Smaily account does not hold the shopper as a subscribed contact, so the back-in-stock email was not sent and the request was removed.',
        'smaily-connect',
      );
    case 'product_unavailable':
      return __('When the back-in-stock email was due, the product was out of stock again or no longer published.', 'smaily-connect');
    case 'bought_since_request':
      return __('The shopper bought the product after asking to be told when it is back.', 'smaily-connect');
    // A contact sync whose newer subscription change already reached Smaily
    // (StaleSubscription::REASON, CON-395).
    case 'stale_subscription':
      return __(
        'The shopper has since changed their newsletter subscription, and the newer choice already reached Smaily.',
        'smaily-connect',
      );
    // A contact sync of a contact who unsubscribed or was deleted in Smaily
    // (OptOutMemory::REASON, CON-520).
    case 'smaily_opt_out':
      return __(
        'The shopper unsubscribed or was deleted in Smaily and has not subscribed again since, so the store does not create or subscribe them again.',
        'smaily-connect',
      );
    // A contact Smaily refused in the contact import (BackfillJob::REASON_REFUSED,
    // CON-431); the row's details carry Smaily's answer code.
    case 'import_refused':
      return __(
        'Smaily refused this contact in the contact import, so it was not imported. The details show Smaily’s answer code.',
        'smaily-connect',
      );
    default:
      return reason;
  }
}
