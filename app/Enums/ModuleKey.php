<?php

declare(strict_types=1);

namespace App\Enums;

enum ModuleKey: string
{
    case Tasks = 'tasks';
    case RecurringTasks = 'recurring_tasks';
    case StudyPlanner = 'study_planner';
    case WorkGroups = 'work_groups';
    case Timeline = 'timeline';

    public function label(): string
    {
        return match ($this) {
            self::Tasks => 'Gestión de Tareas',
            self::RecurringTasks => 'Tareas Recurrentes',
            self::StudyPlanner => 'Planificador de Estudio',
            self::WorkGroups => 'Grupos de Trabajo',
            self::Timeline => 'Línea Temporal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Tasks => 'Creación, asignación y seguimiento de tareas en tablero Kanban.',
            self::RecurringTasks => 'Programación de tareas periódicas (diarias, semanales y mensuales) con calendario.',
            self::StudyPlanner => 'Planificación de bloques de horario de estudio y materias.',
            self::WorkGroups => 'Gestión colaborativa de grupos de trabajo y trazabilidad de entregas.',
            self::Timeline => 'Vista diaria y semanal de disponibilidad y semáforo de tiempo en vivo.',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
