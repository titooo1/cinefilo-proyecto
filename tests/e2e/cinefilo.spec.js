// @ts-check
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

// Devuelve la fecha de mañana según MySQL; sin parámetros; retorna 'YYYY-MM-DD'.
function fechaManana() {
  return mysql('SELECT DATE_ADD(CURDATE(), INTERVAL 1 DAY);');
}

// Devuelve el id de la función destacada de mañana; sin parámetros; retorna string numérico.
function exhibicionManana() {
  return mysql(
    "SELECT e.id_exhibicion FROM exhibicion e " +
    "INNER JOIN pelicula p ON p.id_pelicula = e.id_pelicula " +
    "WHERE p.categoria = 'destacada' AND e.fecha = DATE_ADD(CURDATE(), INTERVAL 1 DAY) " +
    "ORDER BY e.horario LIMIT 1;"
  );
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

// Verifica la cartelera con tres películas y el cambio a la pestaña de preventa; sin parámetros; no retorna valor.
test('cartelera: muestra tres películas y cambia a la preventa', async ({ page }) => {
  await page.goto(`${BASE}/index.php`);

  const peliculasCartelera = page.locator('#cuadricula-peliculas .tarjeta-pelicula:not(.oculto)');
  await expect(peliculasCartelera).toHaveCount(3);

  await page.click('button.boton-pestana[data-pestana="preventa"]');
  await expect(page.locator('article.tarjeta-pelicula[data-categoria="preventa"]')).toBeVisible();
});

// Consulta los horarios por API y por la vista de detalle; sin parámetros; no retorna valor.
test('consulta de horarios: la API y detalle.php muestran la función 2D de mañana', async ({ page, request }) => {
  const fecha = await fechaManana();

  const respuesta = await request.get(
    `${BASE}/api/horarios.php?pelicula_id=1&sucursal_id=1&fecha=${fecha}&formato=2D&audio=DOBLADA`
  );
  expect(respuesta.ok()).toBeTruthy();

  const datos = await respuesta.json();
  expect(datos.ok).toBe(true);
  expect(datos.horarios.length).toBeGreaterThan(0);
  expect(datos.horarios[0].horario).toBe('15:00:00');
  expect(Number(datos.horarios[0].id_exhibicion)).toBeGreaterThan(0);

  await page.goto(`${BASE}/detalle.php?pelicula_id=1`);
  await page.selectOption('#selector-cine', '1');
  await page.click('#grupo-formato .btn-opcion[data-valor="2D"]');
  await page.click('#grupo-audio .btn-opcion[data-valor="DOBLADA"]');
  await page.click(`#grupo-fecha .btn-fecha[data-valor="${fecha}"]`);

  await expect(page.locator('#horarios-disponibles')).toBeVisible();
  await expect(page.locator('#grupo-horas .btn-hora').first()).toHaveText('03:00 PM');
});

// Registra una cuenta por la UI y comprueba el rechazo del correo duplicado; sin parámetros; no retorna valor.
test('registro: crea la cuenta y rechaza el correo duplicado', async ({ page }) => {
  await page.goto(`${BASE}/registro.php?mode=registro`);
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

  await expect(page.locator('#mensaje-estado-auth')).toContainText('El correo ya está registrado.');
});

// Prueba el login correcto y el rechazo de una contraseña incorrecta; sin parámetros; no retorna valor.
test('login: acepta credenciales válidas y rechaza las inválidas', async ({ page, request }) => {
  const registro = await request.post(`${BASE}/api/auth.php?accion=registro`, {
    json: {
      nombre: 'Usuario Login E2E',
      correo: CORREO_LOGIN,
      clave: CLAVE,
      confirmar_clave: CLAVE,
    },
  });
  expect((await registro.json()).ok).toBe(true);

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

// Comprueba que no se avanza sin tickets y que no se eligen más asientos que boletos; sin parámetros; no retorna valor.
test('reserva: límites de tickets y asientos', async ({ page }) => {
  const exhibicionId = await exhibicionManana();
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

// Simula validaciones de pago y confirma una compra real; sin parámetros; no retorna valor.
test('pago: rechaza tarjeta/Yappy inválidos y confirma la compra', async ({ page, request }) => {
  const exhibicionId = await exhibicionManana();

  const registro = await request.post(`${BASE}/api/auth.php?accion=registro`, {
    json: {
      nombre: 'Usuario Pago E2E',
      correo: CORREO_PAGO,
      clave: CLAVE,
      confirmar_clave: CLAVE,
    },
  });
  if (!(await registro.json()).ok) {
    const login = await request.post(`${BASE}/api/auth.php?accion=login`, {
      json: { correo: CORREO_PAGO, clave: CLAVE },
    });
    expect((await login.json()).ok).toBe(true);
  }

  const orden = await request.post(`${BASE}/api/orden.php`, {
    json: {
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

  const luhn = await request.post(`${BASE}/api/compra.php?accion=confirmar`, {
    json: { ...base, metodo: 'tarjeta', numero: '4242424242424243', vencimiento: '12/30' },
  });
  expect(luhn.status()).toBe(400);
  expect((await luhn.json()).mensaje).toContain('Número de tarjeta inválido');

  const yappy = await request.post(`${BASE}/api/compra.php?accion=confirmar`, {
    json: { ...base, metodo: 'yappy', numero: '6' },
  });
  expect(yappy.status()).toBe(400);
  expect((await yappy.json()).mensaje).toMatch(/Número de celular inválido/);

  const vencida = await request.post(`${BASE}/api/compra.php?accion=confirmar`, {
    json: { ...base, metodo: 'tarjeta', numero: '4242424242424242', vencimiento: '01/20' },
  });
  expect(vencida.status()).toBe(400);
  expect((await vencida.json()).mensaje).toContain('vencida');

  const confirmada = await request.post(`${BASE}/api/compra.php?accion=confirmar`, {
    json: { ...base, metodo: 'tarjeta', numero: '4242424242424242', vencimiento: '12/30' },
  });
  expect(confirmada.status()).toBe(200);
  const confirmadaJson = await confirmada.json();
  expect(confirmadaJson.ok).toBe(true);
  expect(confirmadaJson.redirigir).toBe('confirmar.php');

  await page.goto(`${BASE}/confirmar.php`);
  await expect(page.locator('body')).toContainText(/CF-\d{4}-\d{4}/);
  await expect(page.locator('body')).toContainText('Fila G');
  await expect(page.locator('body')).toContainText('Visa **** 4242');

  const confirmadas = mysql(
    `SELECT COUNT(*) FROM reserva WHERE id_exhibicion = ${Number(exhibicionId)} AND estado = 'CONFIRMADA';`
  );
  expect(confirmadas).toBe('1');
});
