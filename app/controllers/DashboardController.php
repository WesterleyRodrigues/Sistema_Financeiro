<?php
// app/controllers/DashboardController.php
// Controlador de exemplo para o Dashboard (placeholder)

class DashboardController {
    public function index() {
        $viewPath = __DIR__ . '/../views/dashboard.php';
        if (file_exists($viewPath)) {
            require_once $viewPath;
            return;
        }

        // Fallback provisório enquanto a view do Dashboard (Fase 4) ainda não foi criada
        echo 'Infraestrutura MVC inicializada com sucesso.';
    }
}
?>