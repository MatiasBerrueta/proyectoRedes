<?php

enum PrioridadPlan: string {
    case BAJA = 'BAJA';
    case MEDIA = 'MEDIA';
    case ALTA = 'ALTA';
}

enum TagPlan: string {
    case MAS_VENDIDO = 'MAS_VENDIDO';
    case MEJOR_PRECIO = 'MEJOR_PRECIO';
    case RECOMENDADO = 'RECOMENDADO';
}

class ModeloPlan {
    private int $idPlan;
    private ?int $idContrato;
    private string $nombre;
    private string $descripcion;
    private float $costo;
    private int $maxJugadores;
    private int $duracion;
    private int $ramGb;
    private ?PrioridadPlan $prioridad;
    private bool $soporte247;
    private ?TagPlan $tag;
    private ?string $fechaContratacion = null;
    private ?string $fechaFinalizacion = null;

    public function __construct(int $idPlan, ?int $idContrato, string $nombre, string $descripcion, float $costo, int $maxJugadores, int $duracion, int $ramGb, ?PrioridadPlan $prioridad, bool $soporte247, ?TagPlan $tag = null) {
        $this->idPlan = $idPlan;
        $this->idContrato = $idContrato;
        $this->nombre = $nombre;
        $this->descripcion = $descripcion;
        $this->costo = $costo;
        $this->maxJugadores = $maxJugadores;
        $this->duracion = $duracion;
        $this->ramGb = $ramGb;
        $this->prioridad = $prioridad;
        $this->soporte247 = $soporte247;
        $this->tag = $tag;
    }

    public static function desdeArrayDB(array $planArray): self {
        $prioridad = isset($planArray['prioridad']) ? PrioridadPlan::from($planArray['prioridad']) : null;
        $tag = isset($planArray['tag']) ? TagPlan::from($planArray['tag']) : null;
        $idContrato = isset($planArray['id_contrato']) ? (int) $planArray['id_contrato'] : null;

        $plan = new self(
            (int) $planArray['id_plan'],
            $idContrato,
            (string) ($planArray['nombre'] ?? ''),
            (string) ($planArray['descripcion'] ?? ''),
            (float) ($planArray['costo'] ?? 0),
            (int) ($planArray['max_jugadores'] ?? 0),
            (int) ($planArray['duracion'] ?? 0),
            (int) ($planArray['ram_gb'] ?? 0),
            $prioridad,
            (bool) ($planArray['soporte_24_7'] ?? false),
            $tag
        );

        $plan->fechaContratacion = $planArray['fecha_contratacion'] ?? null;
        $plan->fechaFinalizacion = $planArray['fecha_finalizacion'] ?? null;

        return $plan;
    }

    public function obtenerIdPlan(): int {
        return $this->idPlan;
    }

    public function obtenerIdContrato(): ?int {
        return $this->idContrato;
    }

    public function obtenerNombre(): string {
        return $this->nombre;
    }

    public function obtenerDescripcion(): string {
        return $this->descripcion;
    }

    public function obtenerCosto(): float {
        return $this->costo;
    }

    public function obtenerMaxJugadores(): int {
        return $this->maxJugadores;
    }

    public function obtenerDuracion(): int {
        return $this->duracion;
    }

    public function obtenerRamGb(): int {
        return $this->ramGb;
    }

    public function obtenerPrioridad(): ?PrioridadPlan {
        return $this->prioridad;
    }

    public function obtenerSoporte247(): bool {
        return $this->soporte247;
    }

    public function obtenerTag(): ?TagPlan {
        return $this->tag;
    }

    public function obtenerFechaContratacion(): ?string {
        return $this->fechaContratacion;
    }

    public function obtenerFechaFinalizacion(): ?string {
        return $this->fechaFinalizacion;
    }

    public function establecerCosto(float $nuevoCosto) {
        $this->costo = $nuevoCosto;
    }

    public function establecerDuracion(int $nuevoDuracion) {
        $this->duracion = $nuevoDuracion;
    }
}
