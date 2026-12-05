<?php
declare(strict_types=1);

final class Validador
{
    /** Dominios de correo aceptados por la plataforma. */
    public const DOMINIOS_CORREO = [
        'gmail.com'      => 'Gmail',
        'googlemail.com' => 'Gmail',
        'hotmail.com'    => 'Hotmail',
        'hotmail.es'     => 'Hotmail',
        'outlook.com'    => 'Outlook',
        'outlook.es'     => 'Outlook',
        'live.com'       => 'Outlook',
        'demo.pa'        => 'ServiBarrio (cuenta de prueba)',
    ];

    private array $errores = [];

        public function requerido(string $campo, mixed $valor): self
    {
        if ($valor === null || $valor === []
            || (is_string($valor) && trim($valor) === '')) {
            $this->errores[$campo] = 'Este campo es obligatorio.';
        }
        return $this;
    }


    public function minimo(string $campo, string $valor, int $n): self
    {
        if (mb_strlen(trim($valor)) < $n) {
            $this->errores[$campo] = "Debe tener al menos {$n} caracteres.";
        }
        return $this;
    }

    public function maximo(string $campo, string $valor, int $n): self
    {
        if (mb_strlen(trim($valor)) > $n) {
            $this->errores[$campo] = "Debe tener como máximo {$n} caracteres.";
        }
        return $this;
    }

    public function email(string $campo, string $valor): self
    {
        $nombre = '[a-z0-9.!#$%&\'*+\/=?^_`{|}~-]{1,64}';
        $dominio = '(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}';
        if (strlen($valor) > 150
            || !preg_match('/^' . $nombre . '@' . $dominio . '$/i', $valor)
            || !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            $this->errores[$campo] = 'Correo electrónico inválido.';
        }
        return $this;
    }

    /** Exige un correo válido y de un dominio admitido (Gmail, Hotmail, Outlook, demo.pa). */
    public function emailPermitido(string $campo, string $valor): self
    {
        $this->email($campo, $valor);
        if ($this->errores[$campo] ?? null) {
            return $this;
        }
        $dominio = strtolower((string) substr(strrchr($valor, '@') ?: '', 1));
        if (!isset(self::DOMINIOS_CORREO[$dominio])) {
            $this->errores[$campo] = 'Solo aceptamos correos de ' . self::listaDominios() . '.';
        }
        return $this;
    }

    public static function listaDominios(): string
    {
        $familias = [];
        foreach (self::DOMINIOS_CORREO as $dominio => $familia) {
            if ($dominio === 'demo.pa') {
                continue;
            }
            $familias[$familia] = true;
        }
        return implode(', ', array_keys($familias)) . ' o @demo.pa';
    }

    /** Acepta teléfonos de Panamá: 7 u 8 dígitos, con +507 y separadores opcionales. */
    public function telefono(string $campo, string $valor): self
    {
        $digitos = (string) preg_replace('/\D+/', '', $valor);
        if (str_starts_with($digitos, '507') && strlen($digitos) > 7) {
            $digitos = substr($digitos, 3);
        }
        if (!preg_match('/^[2-9]\d{6,7}$/', $digitos)) {
            $this->errores[$campo] = 'Teléfono inválido: usa 7 u 8 dígitos (ej. 6123-4567).';
        }
        return $this;
    }

    public static function normalizarTelefono(string $valor): string
    {
        $digitos = (string) preg_replace('/\D+/', '', $valor);
        if (str_starts_with($digitos, '507') && strlen($digitos) > 7) {
            $digitos = substr($digitos, 3);
        }
        if (strlen($digitos) === 8) {
            return substr($digitos, 0, 4) . '-' . substr($digitos, 4);
        }
        if (strlen($digitos) === 7) {
            return substr($digitos, 0, 3) . '-' . substr($digitos, 3);
        }
        return $valor;
    }

    /**
     * Valida una fecha real (no 2026-02-31) en formato Y-m-d.
     */
    public function fecha(
        string $campo,
        string $valor,
        ?string $noAntesDe = null,
        ?string $noDespuesDe = null
    ): self {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if (!$d || $d->format('Y-m-d') !== $valor) {
            $this->errores[$campo] = 'Fecha inválida. Usa el formato AAAA-MM-DD.';
            return $this;
        }
        if ($noAntesDe !== null && $d->format('Y-m-d') < $noAntesDe) {
            $this->errores[$campo] = 'La fecha no puede ser anterior a hoy.';
        } elseif ($noDespuesDe !== null && $d->format('Y-m-d') > $noDespuesDe) {
            $this->errores[$campo] = 'La fecha no puede superar un año desde hoy.';
        }
        return $this;
    }

    public function enLista(string $campo, mixed $valor, array $lista): self
    {
        if (!in_array($valor, $lista, true)) {
            $this->errores[$campo] = 'Valor no permitido.';
        }
        return $this;
    }

    public function agregar(string $campo, string $mensaje): self
    {
        $this->errores[$campo] = $mensaje;
        return $this;
    }

    public function ok(): bool { return $this->errores === []; }
    public function errores(): array { return $this->errores; }
}
