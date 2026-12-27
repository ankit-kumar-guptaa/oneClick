<?php
declare(strict_types=1);

namespace OneClick\Insurer;

/**
 * Everything OneClick needs from an insurer, and nothing more.
 *
 * This interface is the one abstraction in the project that exists before a second
 * implementation does, because it is also the boundary that keeps insurer vocabulary
 * ('SourceSystemID', 'RiskDetails', 'PlanID') out of the service layer. Five methods is
 * the whole seam. If insurer #2 does not fit it, we change the interface and migrate one
 * implementation — cheaper than maintaining a mapping engine we guessed at.
 */
interface InsurerGateway
{
    /** Short machine name used in logs and the database: 'indusind'. */
    public function name(): string;

    /**
     * Eligible covers and add-ons for the given inputs.
     * Side-effect free, therefore safe to retry.
     */
    public function coverage(string $productCode, Envelope $envelope): Envelope;

    /**
     * Price a filled envelope. Side-effect free, therefore safe to retry.
     * MUST NOT create anything the customer could be billed for.
     */
    public function premium(string $productCode, Envelope $envelope): Envelope;

    /**
     * Create a proposal at the insurer. NOT side-effect free.
     *
     * $idempotencyKey is ours, not theirs: we store it UNIQUE so a double submit cannot
     * create two proposals on our side. The insurer has no such guarantee (question C15),
     * so on timeout the caller resolves with proposalStatus() instead of retrying.
     */
    public function createProposal(string $productCode, Envelope $envelope, string $idempotencyKey): Envelope;

    /** Where to send the customer to pay. */
    public function paymentUrl(string $proposalNo, string $amount, string $returnUrl, array $extra = []): string;

    /** Server-to-server truth about a proposal. The only basis for marking a payment paid. */
    public function proposalStatus(string $proposalNo): ProposalStatus;

    /** A link to the policy schedule PDF. Treat as short-lived; fetch fresh each time. */
    public function scheduleLink(string $policyNo): string;
}
