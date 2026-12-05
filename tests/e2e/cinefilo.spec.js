// @ts-check
// Escenario: Apache + MySQL de XAMPP sirviendo CINEFILO en http://localhost/cinefi.
// Datos: base cinefilos recién importada, cartelera desde 2026-12-07 y cuentas e2e.*.
// Resultado: flujo real en Chromium de cartelera, registro, login, reserva y pago.
import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const BASE = 'http://localhost/cinefi';
const MYSQL = 'C:\\xampp\\mysql\\bin\\mysql.exe';
const CLAVE = 'clave-e2e-123';
const CORREO_REGISTRO = 'e2e.registro@cinefilo.test';
const CORREO_LOGIN = 'e2e.login@cinefilo.test';
const CORREO_PAGO = 'e2e.pago@cinefilo.test';

// Ejecuta SQL en MySQL local; recibe una sentencia; retorna la salida sin espacios extremos.
function mysql(sql) {
  return execFileSync(
    MYSQL,
    ['-u', 'root', '--batch', '--skip-column-names', '-e', `USE cinefilos; ${sql}`],
    { encoding: 'utf8' }
  ).trim();
}

// Devuelve la primera fecha de cartelera cargada; sin parámetros; retorna 'YYYY-MM-DD'.
function fechaCartelera() {
  return mysql(
    "SELECT MIN(e.fecha) FROM exhibicion e " +
    "INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula " +
    "WHERE p.categoria = 'cartelera';"
  );
}

// Devuelve el id de la primera función de cartelera; sin parámetros; retorna string numérico.
function exhibicionCartelera() {
  return mysql(
    "SELECT e.id_exhibicion FROM exhibicion e " +
    "INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula " +
    "WHERE p.categoria = 'cartelera' " +
    "ORDER BY e.fecha, e.horario LIMIT 1;"
  );
}

// Convierte '14:30:00' a '02:30 PM'; recibe la hora de MySQL; retorna texto de 12 horas.
function hora12(horario) {
  const [horaTexto, minuto] = String(horario).split(':');
  let hora = parseInt(horaTexto, 10);
  const sufijo = hora >= 12 ? 'PM' : 'AM';
  hora = hora % 12 || 12;
  return String(hora).padStart(2, '0') + ':' + minuto + ' ' + sufijo;
}

// Borra cuentas, boletos, reservas de prueba y bloqueos pendientes; sin parámetros; no retorna valor.
function limpiarDatosPrueba() {
  const correos = `'${CORREO_REGISTRO}', '${CORREO_LOGIN}', '${CORREO_PAGO}'`;
  mysql(`
    DELETE r FROM reserva r
      INNER JOIN boleto b ON b.id_boleto = r.id_boleto
      INNER JOIN cliente c ON c.id_cliente = b.id_cliente
      WHERE c.correo IN (${correos});
    DELETE b FROM boleto b
      INNER JOIN cliente c ON c.id_cliente = b.id_cliente
      WHERE c.correo IN (${correos});
    DELETE FROM cliente WHERE correo IN (${correos});
    DELETE FROM reserva WHERE estado = 'PENDIENTE';
  `);
}

// Limpia las cuentas, boletos y bloqueos de prueba antes de cada prueba E2E; no retorna valor.
test.beforeEach(async () => {
  limpiarDatosPrueba();
});

// Limpia las cuentas, boletos y bloqueos de prueba después del conjunto E2E; no retorna valor.
test.afterAll(async () => {
  limpiarDatosPrueba();
});

// Escenario: portada con pestañas cartelera/preventa. Datos: índice y 5 banners activos.
// Resultado: 4 películas visibles, cambio a preventa, header de 64px y logo de 42px.
test('cartelera: muestra cuatro películas y cambia a la preventa', async ({ page }) => {
  await page.goto(`${BASE}/index.php`);

  const peliculasCartelera = page.locator('#cuadricula-peliculas .tarjeta-pelicula:not(.oculto)');
  await expect(peliculasCartelera).toHaveCount(4);

  await expect(page.locator('.barra-navegacion')).toHaveCSS('height', '64px');
  await expect(page.locator('.logo-header-img')).toHaveCSS('height', '42px');
  expect(mysql('SELECT COUNT(*) FROM banner_carrusel WHERE activo = 1;')).toBe('5');

  // Enlaces legales: PDFs en assets/docs y apertura en pestaña nueva.
  const enlaceTerminos = page.locator('footer a', { hasText: 'Términos y condiciones' });
  await expect(enlaceTerminos).toHaveAttribute('href', 'assets/docs/terminos-condiciones.pdf');
  await expect(enlaceTerminos).toHaveAttribute('target', '_blank');
  await expect(enlaceTerminos).toHaveAttribute('rel', 'noopener noreferrer');

  await page.click('button.boton-pestana[data-pestana="preventa"]');
  await expect(page.locator('article.tarjeta-pelicula[data-categoria="preventa"]')).toBeVisible();
});

// Escenario: consulta de horarios por API y por detalle.php. Datos: película 2, sucursal 1, 2D doblada.
// Resultado: la API devuelve una hora real y detalle.php muestra esa misma hora en 12 horas.
test('consulta de horarios: la API y detalle.php muestran la función 2D de cartelera', async ({ page, request }) => {
  const fecha = await fechaCartelera();

  const respuesta = await request.get(
    `${BASE}/api/horarios.php?pelicula_id=2&sucursal_id=1&fecha=${fecha}&formato=2D&audio=DOBLADA`
  );
  expect(respuesta.ok()).toBeTruthy();

  const datos = await respuesta.json();
  expect(datos.ok).toBe(true);
  expect(datos.horarios.length).toBeGreaterThan(0);
  expect(datos.horarios[0].horario).toMatch(/^\d{2}:\d{2}:\d{2}$/);
  expect(Number(datos.horarios[0].id_exhibicion)).toBeGreaterThan(0);

  await page.goto(`${BASE}/detalle.php?pelicula_id=2`);
  await page.selectOption('#selector-cine', '1');
  await page.click('#grupo-formato .btn-opcion[data-valor="2D"]');
  await page.click('#grupo-audio .btn-opcion[data-valor="DOBLADA"]');
  await page.click(`#grupo-fecha .btn-fecha[data-valor="${fecha}"]`);

  await expect(page.locator('#horarios-disponibles')).toBeVisible();
  await expect(page.locator('#grupo-horas .btn-hora').first()).toHaveText(hora12(datos.horarios[0].horario));
});

// Escenario: alta desde la UI y segundo intento con el mismo correo. Datos: e2e.registro@cinefilo.test.
// Resultado: primer intento abre perfil.php y el duplicado muestra el error en #error-registro.
test('registro: crea la cuenta y rechaza el correo duplicado', async ({ page }) => {
  await page.goto(`${BASE}/registro.php?mode=registro`);

  // El enlace de términos del registro también apunta al PDF legal.
  await expect(page.locator('label[for="acepta-terminos"] a')).toHaveAttribute(
    'href',
    'assets/docs/terminos-condiciones.pdf'
  );

  await page.fill('#nombre-registro', 'Usuario Registro E2E');
  await page.fill('#correo-registro', CORREO_REGISTRO);
  await page.fill('#clave-registro', CLAVE);
  await page.fill('#confirmar-clave-registro', CLAVE);
  await page.check('#acepta-terminos');
  await page.click('#formulario-registro button[type="submit"]');

  await page.waitForURL(/perfil\.php/);
  await expect(page.locator('#perfil-email')).toHaveText(CORREO_REGISTRO);

  await page.goto(`${BASE}/api/auth.php?action=logout`);
  await page.goto(`${BASE}/registro.php?mode=registro`);
  await page.fill('#nombre-registro', 'Usuario Registro E2E');
  await page.fill('#correo-registro', CORREO_REGISTRO);
  await page.fill('#clave-registro', CLAVE);
  await page.fill('#confirmar-clave-registro', CLAVE);
  await page.check('#acepta-terminos');
  await page.click('#formulario-registro button[type="submit"]');

  await expect(page.locator('#error-registro')).toContainText('El correo ya está registrado.');
});

// Escenario: login correcto y luego contraseña incorrecta. Datos: e2e.login@cinefilo.test.
// Resultado: el login válido abre perfil.php y el inválido muestra #error-ingreso con el mensaje esperado.
test('login: acepta credenciales válidas y rechaza las inválidas', async ({ page, request }) => {
  const registro = await request.post(`${BASE}/api/auth.php?accion=registro`, {
    data: {
      nombre: 'Usuario Login E2E',
      correo: CORREO_LOGIN,
      clave: CLAVE,
      confirmar_clave: CLAVE,
    },
  });
  if (!(await registro.json()).ok) {
    const login = await request.post(`${BASE}/api/auth.php?accion=login`, {
      data: { correo: CORREO_LOGIN, clave: CLAVE },
    });
    expect((await login.json()).ok).toBe(true);
  }

  await page.goto(`${BASE}/registro.php?mode=login&redirigir=perfil.php`);
  await page.fill('#correo-ingreso', CORREO_LOGIN);
  await page.fill('#clave-ingreso', CLAVE);
  await page.click('#formulario-ingreso button[type="submit"]');

  await page.waitForURL(/perfil\.php/);
  await expect(page.locator('#perfil-email')).toHaveText(CORREO_LOGIN);

  await page.goto(`${BASE}/api/auth.php?action=logout`);
  await page.goto(`${BASE}/registro.php?mode=login`);
  await page.fill('#correo-ingreso', CORREO_LOGIN);
  await page.fill('#clave-ingreso', 'clave-incorrecta');
  await page.click('#formulario-ingreso button[type="submit"]');

  await expect(page.locator('#error-ingreso')).toContainText('Correo o contraseña incorrectos.');
});

// Escenario: selección de asientos como invitado. Datos: una función de cartelera y 1 boleto.
// Resultado: no avanza sin tickets y el segundo asiento no supera el límite de 1.
test('reserva: límites de tickets y asientos', async ({ page }) => {
  const exhibicionId = await exhibicionCartelera();
  await page.goto(`${BASE}/reserva.php?exhibicion_id=${exhibicionId}`);

  const btnInvitado = page.locator('.btn-invitado-link');
  if (await btnInvitado.isVisible().catch(() => false)) {
    await btnInvitado.click();
  }

  await expect(page.locator('#btn-continuar-asientos')).toHaveClass(/deshabilitado/);
  await page.locator('.tarjeta-boleto-item').first().locator('.btn-circulo-sumar').click();
  await expect(page.locator('#cant-adulto')).toHaveText('1');
  await expect(page.locator('#btn-continuar-asientos')).not.toHaveClass(/deshabilitado/);

  await page.click('#btn-continuar-asientos');
  await expect(page.locator('#paso-2')).toBeVisible();

  const disponibles = page.locator('#mapa-asientos-container .asiento-btn.disponible');
  await expect(disponibles.first()).toBeVisible();
  await disponibles.nth(0).click();
  await expect(page.locator('#txt-tickets-contador')).toContainText('Límite alcanzado: 1 de 1');

  await disponibles.nth(1).click();
  await expect(page.locator('#mapa-asientos-container .asiento-btn.seleccionado')).toHaveCount(1);
  await expect(page.locator('#txt-tickets-contador')).toContainText('1 de 1');
});

// Escenario: compra real con tarjeta/Yappy inválidos y una tarjeta aprobada. Datos: asiento G1 y 4242...42.
// Resultado: la API rechaza con 400/402 y la compra válida muestra boleto CF-2026-XXXX con póster vertical de 110x165.
test('pago: rechaza tarjeta/Yappy inválidos y confirma la compra', async ({ page }) => {
  const exhibicionId = await exhibicionCartelera();
  const solicitud = page.request;

  const registro = await solicitud.post(`${BASE}/api/auth.php?accion=registro`, {
    data: {
      nombre: 'Usuario Pago E2E',
      correo: CORREO_PAGO,
      clave: CLAVE,
      confirmar_clave: CLAVE,
    },
  });
  if (!(await registro.json()).ok) {
    const login = await solicitud.post(`${BASE}/api/auth.php?accion=login`, {
      data: { correo: CORREO_PAGO, clave: CLAVE },
    });
    expect((await login.json()).ok).toBe(true);
  }

  const orden = await solicitud.post(`${BASE}/api/orden.php`, {
    data: {
      exhibicion_id: Number(exhibicionId),
      cantidades: { adulto: 1 },
      asientos: ['G1'],
    },
  });
  expect(orden.status()).toBe(200);
  expect((await orden.json()).ok).toBe(true);

  const base = {
    nombre: 'Usuario',
    apellido: 'Pago E2E',
    email: CORREO_PAGO,
    cvv: '123',
  };

  const luhn = await solicitud.post(`${BASE}/api/compra.php?accion=confirmar`, {
    data: { ...base, metodo: 'tarjeta', numero: '4242424242424243', vencimiento: '12/30' },
  });
  expect(luhn.status()).toBe(400);
  expect((await luhn.json()).mensaje).toContain('Número de tarjeta inválido');

  const yappy = await solicitud.post(`${BASE}/api/compra.php?accion=confirmar`, {
    data: { ...base, metodo: 'yappy', numero: '6' },
  });
  expect(yappy.status()).toBe(400);
  expect((await yappy.json()).mensaje).toMatch(/Número de celular inválido/);

  const vencida = await solicitud.post(`${BASE}/api/compra.php?accion=confirmar`, {
    data: { ...base, metodo: 'tarjeta', numero: '4242424242424242', vencimiento: '01/20' },
  });
  expect(vencida.status()).toBe(400);
  expect((await vencida.json()).mensaje).toContain('vencida');

  const confirmada = await solicitud.post(`${BASE}/api/compra.php?accion=confirmar`, {
    data: { ...base, metodo: 'tarjeta', numero: '4242424242424242', vencimiento: '12/30' },
  });
  expect(confirmada.status()).toBe(200);
  const confirmadaJson = await confirmada.json();
  expect(confirmadaJson.ok).toBe(true);
  expect(confirmadaJson.redirigir).toBe('confirmar.php');

  await page.goto(`${BASE}/confirmar.php`);
  await expect(page.locator('body')).toContainText(/CF-\d{4}-\d{4}/);
  await expect(page.locator('body')).toContainText('Fila G');
  await expect(page.locator('body')).toContainText('Visa **** 4242');

  // Confirmación limpia: sin franja panorámica y con la portada vertical oficial.
  await expect(page.locator('.franja-pelicula-pasos')).toHaveCount(0);
  await expect(page.locator('.ticket-poster-recto .img-poster')).toBeVisible();
  const cajaPoster = await page.locator('.ticket-poster-recto').boundingBox();
  expect(Math.round(cajaPoster.width)).toBe(110);
  expect(Math.round(cajaPoster.height)).toBe(165);

  // Botones finales con texto blanco garantizado.
  await expect(page.locator('.btn-accion-regresar')).toHaveCSS('color', 'rgb(255, 255, 255)');
  await expect(page.locator('.btn-accion-imprimir')).toHaveCSS('color', 'rgb(255, 255, 255)');

  const confirmadas = mysql(
    `SELECT COUNT(*) FROM reserva WHERE id_exhibicion = ${Number(exhibicionId)} AND estado = 'CONFIRMADA';`
  );
  expect(confirmadas).toBe('1');
});
