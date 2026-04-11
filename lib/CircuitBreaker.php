<?php
/**
 * Circuit breaker mínimo (B1.2): contador de falhas consecutivas + janela OPEN
 * em `aq_config` (chave `cb_{suffix}`), partilhável entre pedidos PHP.
 *
 * Estado no campo `token` (JSON): `{"f": falhas, "u": open_until_unix}`.
 * `u` > time() ⇒ circuito OPEN (allow() = false). Sucesso repõe f e u.
 */
final class CircuitBreaker
{
    private const KEY_PREFIX = 'cb_';

    public function __construct(
        private PDO $pdo,
        private string $suffix,
        private int $failureThreshold = 5,
        private int $openSeconds = 90,
    ) {
        if (!preg_match('/^[a-z0-9_]+$/', $this->suffix)) {
            throw new InvalidArgumentException('CircuitBreaker: suffix inválido');
        }
    }

    private function chave(): string
    {
        return self::KEY_PREFIX . $this->suffix;
    }

    /** @return array{f:int,u:int} */
    private function read(): array
    {
        $st = $this->pdo->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
        $st->execute([$this->chave()]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['token'] === null || $row['token'] === '') {
            return ['f' => 0, 'u' => 0];
        }
        $j = json_decode((string) $row['token'], true);
        if (!is_array($j)) {
            return ['f' => 0, 'u' => 0];
        }
        return [
            'f' => max(0, (int) ($j['f'] ?? 0)),
            'u' => max(0, (int) ($j['u'] ?? 0)),
        ];
    }

    private function write(array $state): void
    {
        $tok = json_encode(['f' => $state['f'], 'u' => $state['u']]);
        $this->pdo->prepare(
            'INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)'
        )->execute([$this->chave(), $tok, '2099-12-31 23:59:59']);
    }

    /** Se false, não chamar o serviço externo — devolver resposta degradada. */
    public function allow(): bool
    {
        $s = $this->read();
        $u = $s['u'] ?? 0;
        $now = time();
        if ($u > $now) {
            return false;
        }
        if ($u > 0 && $u <= $now) {
            $this->write(['f' => 0, 'u' => 0]);
        }
        return true;
    }

    public function recordSuccess(): void
    {
        $this->write(['f' => 0, 'u' => 0]);
    }

    public function recordFailure(): void
    {
        $s = $this->read();
        if (($s['u'] ?? 0) > time()) {
            return;
        }
        $f = (int) ($s['f'] ?? 0) + 1;
        if ($f >= $this->failureThreshold) {
            $this->write(['f' => 0, 'u' => time() + $this->openSeconds]);
        } else {
            $this->write(['f' => $f, 'u' => 0]);
        }
    }
}
