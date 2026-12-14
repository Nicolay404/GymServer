<?php
/**
 * Pie del layout (CLIENTE). Muestra evidencia de la arquitectura
 * Cliente-Servidor: IP del nodo que atendió y desde dónde llegó la petición.
 */

$serverIp = $_SERVER['SERVER_ADDR'] ?? 'desconocida';
$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
$forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
?>
    </main>

    <footer class="footer">
        <div class="node-strip" aria-label="Nodos de la arquitectura">
            <span class="node"><i class="dot dot-client"></i>CLIENTE <b class="mono"><?= e($forwarded !== '' ? $forwarded : $clientIp) ?></b></span>
            <span class="node-arrow" aria-hidden="true">→ HTTP →</span>
            <?php if ($forwarded !== '') : ?>
                <span class="node"><i class="dot dot-proxy"></i>NODO CLIENTE (proxy) <b class="mono"><?= e($clientIp) ?></b></span>
                <span class="node-arrow" aria-hidden="true">→</span>
            <?php endif; ?>
            <span class="node"><i class="dot dot-server"></i>SERVIDOR <b class="mono"><?= e($serverIp) ?></b> · <?= e(gethostname() ?: '') ?></span>
        </div>
        <p class="footer-copy">FORJA Centro de Entrenamiento · Arquitectura Cliente-Servidor MVC · PHP + PostgreSQL ·
            <a href="<?= e(url('privacy')) ?>">Política de privacidad</a></p>
    </footer>
</div>
<script src="<?= e(asset('/assets/js/main.js')) ?>"></script>
</body>
</html>
