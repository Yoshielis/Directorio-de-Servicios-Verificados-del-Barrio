<?php
declare(strict_types=1);

final class Validador
{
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

    public function email(string $campo, string $valor): self
    {
        if (!filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            $this->errores[$campo] = 'Correo electrónico inválido.';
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
