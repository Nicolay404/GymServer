<?php
/**
 * Política de privacidad (CLIENTE) - LOPDP Ecuador (Registro Oficial Supl. 459, 26-may-2021).
 */

$pageTitle = 'Política de privacidad';
$pageNumber = '00';
require __DIR__ . '/../layouts/header.php';
?>
<section class="page-head">
    <div>
        <p class="eyebrow mono">00 / PRIVACIDAD</p>
        <h1>Política de privacidad</h1>
        <p class="subtitle">Cómo FORJA trata tus datos personales, conforme a la Ley Orgánica de Protección de Datos Personales del Ecuador (LOPDP).</p>
    </div>
</section>
<div class="tape" aria-hidden="true"></div>

<article class="card prose">
    <h2>1. Responsable del tratamiento</h2>
    <p>FORJA Centro de Entrenamiento (proyecto académico). Contacto para ejercer derechos: <span class="mono">privacidad@forja.ec</span>.</p>

    <h2>2. Datos que tratamos y para qué</h2>
    <ul>
        <li><strong>Identificación y contacto</strong> (nombre, email, teléfono): gestionar tu membresía y comunicarnos contigo.</li>
        <li><strong>Pagos</strong> (monto, fecha, método): facturación y control de vigencia. No guardamos números de tarjeta.</li>
        <li><strong>Accesos</strong> (fecha y hora de entrada/salida): control de aforo y seguridad.</li>
        <li><strong>Casilleros y compras</strong>: prestación del servicio contratado.</li>
        <li><strong>Rutinas y alimentación</strong>: elaborar tu plan de entrenamiento y nutrición. Los datos de alimentación son <strong>datos de salud (sensibles)</strong> y solo se tratan con tu <strong>consentimiento explícito y separado</strong> (art. 26).</li>
    </ul>

    <h2>3. Base legal</h2>
    <p>Tu consentimiento libre, específico, informado e inequívoco (art. 7-8), que registramos con fecha y hora, y la ejecución del contrato de membresía.</p>

    <h2>4. Minimización y conservación</h2>
    <p>Solo pedimos los datos necesarios para cada finalidad. Los registros de acceso se conservan como máximo 12 meses; los demás datos, mientras la membresía esté vigente y hasta 2 años después por obligaciones contables, salvo que solicites su eliminación antes.</p>

    <h2>5. Tus derechos</h2>
    <p>Puedes ejercer en cualquier momento tus derechos de <strong>acceso, rectificación, eliminación, oposición, portabilidad</strong> y a revocar tu consentimiento (art. 13-21). En el sistema esto se implementa con la ficha del miembro (acceso), la edición (rectificación), la exportación JSON (portabilidad) y la eliminación total de datos.</p>

    <h2>6. Seguridad</h2>
    <p>Aplicamos medidas técnicas y organizativas (art. 37): consultas parametrizadas contra inyección SQL, protección CSRF, escape de salidas contra XSS, cabeceras de seguridad, credenciales fuera del código y un <strong>registro de auditoría</strong> de las operaciones sobre datos personales (sin guardar el contenido del dato).</p>

    <h2>7. Autoridad de control</h2>
    <p>Si consideras que tus derechos no fueron atendidos, puedes acudir a la Superintendencia de Protección de Datos Personales del Ecuador.</p>
</article>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
