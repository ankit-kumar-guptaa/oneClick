<?php
declare(strict_types=1);

namespace OneClick\Insurer;

/**
 * The insurer's authoritative answer about a proposal.
 *
 * This is the ONLY thing that may mark a payment successful. The gateway's browser
 * redirect is an unsigned query string the customer can type themselves, so it is a hint
 * for the audit log and nothing more.
 */
final class ProposalStatus
{
    public function __construct(
        public readonly string $proposalNo,
        public readonly ?string $policyNo,
        public readonly string $proposalStatus,
        public readonly ?string $stageStatus = null,
        public readonly ?string $insuredName = null,
        public readonly ?string $subReason = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * A policy exists only when the insurer gives us a policy number.
     *
     * NOTE: the exact status vocabulary is question B7 to IndusInd — the kit documents
     * 'NEW' and nothing else. Until they answer, the policy number is the test, because
     * the insurer does not issue one for an unpaid proposal.
     */
    public function isIssued(): bool
    {
        return $this->policyNo !== null && trim($this->policyNo) !== '';
    }

    public function isPending(): bool
    {
        return !$this->isIssued()
            && in_array(strtoupper($this->proposalStatus), ['NEW', 'PENDING', 'INPROGRESS'], true);
    }
}
