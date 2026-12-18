<?php

namespace Avvertix\DmarcReportParser\Data;

/**
 * @see PolicyEvaluatedType https://datatracker.ietf.org/doc/html/rfc7489#autoid-87
 */
final class PolicyEvaluated
{
    public function __construct(

        public readonly DispositionType $disposition,

        public readonly DmarcResultType $dkim,

        public readonly DmarcResultType $spf,

        /**
         * Reasons that may affect DMARC disposition or execution thereof
         *
         * @var PolicyOverrideReason[]
         */
        public readonly array $reasons = [],

    ) {}

    /**
     * Whether the messages passed DMARC, that is when at least one between DKIM and SPF passed.
     *
     * This does not tell how the receiver handled the messages, see $disposition.
     *
     * @see RFC 9990, Section 3.1.1.9
     */
    public function passed(): bool
    {
        return $this->dkim === DmarcResultType::PASS
            || $this->spf === DmarcResultType::PASS;
    }

    /**
     * @param  array<string, mixed>  $policy
     */
    public static function fromArray(array $policy): self
    {
        $reasons = $policy['reason'] ?? [];

        if ($reasons['type'] ?? false) {
            $reasons = [$reasons];
        }

        return new self(
            disposition: DispositionType::from($policy['disposition'] ?? ''),
            dkim: DmarcResultType::from($policy['dkim'] ?? ''),
            spf: DmarcResultType::from($policy['spf'] ?? ''),
            reasons: empty($reasons) ? [] : array_map(fn (array $item) => PolicyOverrideReason::fromArray($item), $reasons),
        );
    }
}
