<?php
/**
 * AuditoriaController - Controlador de auditoría y registro de actividad
 */
class AuditoriaController extends BaseController
{
    /**
     * Muestra el listado de actividad con filtros
     */
    public function index(): void
    {
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores pueden acceder a la auditoría.');
            $this->redirect('/dashboard');
        }

        $filtros = [
            'modulo' => $this->get('modulo', ''),
            'accion' => $this->get('accion', ''),
            'usuario_id' => $this->get('usuario_id', ''),
            'fecha_desde' => $this->get('fecha_desde', ''),
            'fecha_hasta' => $this->get('fecha_hasta', ''),
            'buscar' => $this->get('buscar', ''),
        ];

        $pagina = max(1, (int) $this->get('pagina', 1));

        $resultado = AuditoriaModel::filtrar($filtros, $pagina);
        $usuarios = AuditoriaModel::usuariosActivos();

        $this->render('auditoria/index', [
            'title' => 'Auditoría',
            'registros' => $resultado['registros'],
            'total' => $resultado['total'],
            'pagina' => $resultado['pagina'],
            'por_pagina' => $resultado['por_pagina'],
            'total_paginas' => $resultado['total_paginas'],
            'filtros' => $filtros,
            'usuarios' => $usuarios,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Auditoría']
            ]
        ]);
    }
}
