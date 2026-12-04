<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/TwoFactor.php';

/** 2FA por aplicativo autenticador (TOTP, RFC 6238) e códigos de recuperação. */
final class TwoFactorTest extends TestCase
{
    // Segredo da RFC 6238 (ASCII "12345678901234567890") em base32.
    private const RFC = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function testMatchesRfc6238Vectors(): void
    {
        // Vetores SHA1 da RFC (8 dígitos) reduzidos aos 6 últimos.
        $this->assertSame('287082', TwoFactor::codigo(self::RFC, intdiv(59, 30)));
        $this->assertSame('081804', TwoFactor::codigo(self::RFC, intdiv(1111111109, 30)));
        $this->assertSame('005924', TwoFactor::codigo(self::RFC, intdiv(1234567890, 30)));
        $this->assertSame('279037', TwoFactor::codigo(self::RFC, intdiv(2000000000, 30)));
    }

    public function testBase32RoundTrip(): void
    {
        $bin = random_bytes(20);
        $this->assertSame($bin, TwoFactor::base32Decode(TwoFactor::base32Encode($bin)));
        $this->assertSame(32, strlen(TwoFactor::novoSegredo()));
    }

    public function testAcceptsOneStepDriftAndBlocksReuse(): void
    {
        $t = 1111111109;
        $passo = intdiv($t, 30);
        $anterior = TwoFactor::codigo(self::RFC, $passo - 1);

        $this->assertSame($passo - 1, TwoFactor::verificar(self::RFC, $anterior, null, $t), 'relógio 30 s atrasado');
        $this->assertNull(TwoFactor::verificar(self::RFC, $anterior, $passo - 1, $t), 'mesmo código não vale duas vezes');
        $this->assertNull(TwoFactor::verificar(self::RFC, TwoFactor::codigo(self::RFC, $passo - 2), null, $t), 'fora da janela');
        $this->assertNull(TwoFactor::verificar(self::RFC, '12345', null, $t));
    }

    public function testRecoveryCodesWorkOnce(): void
    {
        [$codigos, $json] = TwoFactor::novosCodigosRecuperacao();
        $this->assertCount(8, $codigos);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{5}-[0-9a-f]{5}$/', $codigos[0]);

        $depois = TwoFactor::usarRecuperacao($json, strtoupper(str_replace('-', '', $codigos[3])));
        $this->assertNotNull($depois, 'aceita sem hífen e em maiúsculas');
        $this->assertSame(7, TwoFactor::restantes($depois));
        $this->assertNull(TwoFactor::usarRecuperacao($depois, $codigos[3]), 'não vale de novo');
    }

    public function testSecretIsEncrypted(): void
    {
        if (! defined('APP_KEY')) {
            define('APP_KEY', 'chave-de-teste');
        }
        $c = TwoFactor::cifrar(self::RFC);
        $this->assertStringNotContainsString(self::RFC, $c);
        $this->assertSame(self::RFC, TwoFactor::decifrar($c));
        $this->assertNull(TwoFactor::decifrar('g1:' . base64_encode(random_bytes(40))));
    }

    public function testOtpauthUri(): void
    {
        $u = TwoFactor::uri(self::RFC, 'admin@aquaiot.com.br');
        $this->assertStringStartsWith('otpauth://totp/AquaIOT%3Aadmin%40aquaiot.com.br?secret=' . self::RFC, $u);
        $this->assertStringContainsString('issuer=AquaIOT', $u);
    }
}
