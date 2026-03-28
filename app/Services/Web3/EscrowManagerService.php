<?php

declare(strict_types=1);

namespace App\Services\Web3;

use App\Enums\EscrowStatus;
use App\Exceptions\EscrowFundTransferException;
use App\Models\Escrow;
use App\Models\Project;
use Throwable;

/**
 * Coordinates escrow lifecycle: deploy metadata on-chain (via relayer or client), verify deposits, release payouts.
 *
 * Signing, nonce management, and gas are intentionally out of scope for this scaffold.
 */
final class EscrowManagerService
{
    public function __construct(
        private readonly EscrowSyncService $escrowSync,
    ) {}

    /**
     * Deploy (or register) the smart escrow contract for the project and persist the {@see Escrow} row.
     *
     * Full flow: compile bytecode → broadcast `new Escrow(...)` → store `smart_contract_address` + chain id.
     * This MVP creates only the database row; populate {@see Escrow::$smart_contract_address} after deployment.
     *
     * @throws EscrowFundTransferException If a consistent escrow row cannot be created (e.g. duplicate project escrow).
     */
    public function deployContract(Project $project): Escrow
    {
        $existing = $project->escrow;
        if ($existing !== null) {
            return $existing;
        }

        try {
            /** @var Escrow $escrow */
            $escrow = $project->escrow()->create([
                'escrow_status' => EscrowStatus::Pending,
                'smart_contract_address' => null,
                'transaction_hash' => null,
            ]);

            return $escrow;
        } catch (Throwable $e) {
            throw new EscrowFundTransferException(
                'Failed to initialize escrow record: '.$e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Confirm on-chain that funds are locked in the escrow (RPC receipt / indexer).
     *
     * @return bool True if the escrow transitioned to {@see EscrowStatus::Funded} or already funded.
     */
    public function verifyDeposit(Escrow $escrow): bool
    {
        $before = $escrow->escrow_status;

        $this->escrowSync->syncEscrow($escrow);
        $escrow->refresh();

        return $escrow->escrow_status === EscrowStatus::Funded
            || $before === EscrowStatus::Funded;
    }

    /**
     * Release escrowed funds to the payee (per contract rules) and return the broadcast transaction hash.
     *
     * @return string Hex transaction hash (0x-prefixed) from the network.
     *
     * @throws EscrowFundTransferException When signing/broadcast fails or preconditions (audit, role) are not met.
     */
    public function releaseFunds(Escrow $escrow): string
    {
        if ($escrow->smart_contract_address === null || $escrow->smart_contract_address === '') {
            throw new EscrowFundTransferException('Cannot release: smart contract address is not set.');
        }

        if ($escrow->escrow_status !== EscrowStatus::Funded) {
            throw new EscrowFundTransferException('Cannot release: escrow is not in funded state.');
        }

        // Scaffold: integrate relayer wallet / MetaMask flow and replace with real tx hash.
        throw new EscrowFundTransferException(
            'On-chain release not implemented: configure relayer and call contract release/refund method.'
        );
    }
}
