// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

/**
 * @title AionEscrow (Polygon / testnet skeleton)
 * @notice Minimal stake pattern: client deposits; arbiter releases to payee or refunds client.
 *         Deploy on Amoy/Sepolia, point Laravel `smart_contract_address` + deposit TX in `escrows`.
 */
contract AionEscrow {
    address public client;
    address payable public payee;
    address public arbiter;
    IERC20 public token;
    uint256 public amount;
    bool public funded;
    bool public released;
    bool public refunded;

    event Funded(uint256 amount);
    event Released(uint256 toPayee, uint256 feeToArbiter);
    event Refunded(uint256 toClient);

    modifier onlyArbiter() {
        require(msg.sender == arbiter, "not arbiter");
        _;
    }

    constructor(address _client, address payable _payee, address _arbiter, address _token) {
        client = _client;
        payee = _payee;
        arbiter = _arbiter;
        token = IERC20(_token);
    }

    function fund(uint256 _amount) external {
        require(msg.sender == client, "not client");
        require(!funded, "funded");
        require(_amount > 0, "amount");
        amount = _amount;
        require(token.transferFrom(client, address(this), _amount), "transfer");
        funded = true;
        emit Funded(_amount);
    }

    function release(uint256 platformFee) external onlyArbiter {
        require(funded && !released && !refunded, "state");
        require(platformFee < amount, "fee");
        released = true;
        uint256 toPayee = amount - platformFee;
        require(token.transfer(payee, toPayee), "payee");
        if (platformFee > 0) {
            require(token.transfer(arbiter, platformFee), "fee");
        }
        emit Released(toPayee, platformFee);
    }

    function refund() external onlyArbiter {
        require(funded && !released && !refunded, "state");
        refunded = true;
        require(token.transfer(client, amount), "refund");
        emit Refunded(amount);
    }
}

interface IERC20 {
    function transferFrom(address from, address to, uint256 value) external returns (bool);
    function transfer(address to, uint256 value) external returns (bool);
}
