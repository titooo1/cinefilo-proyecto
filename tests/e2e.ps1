# PRUEBA E2E (fin a fin) - CINEFILO sobre PHP nativo
# Levanta el servidor embebido de PHP y recorre el flujo completo:
# vistas -> sesión -> horarios -> registro -> orden -> cupón -> pago ->
# confirmación -> CinePoints -> logout. Limpia los datos al finalizar.
#
# Requisitos: XAMPP (php.exe, mysql.exe) activo y base importada.
# Ejecutar:  powershell -ExecutionPolicy Bypass -File tests\e2e.ps1

$ErrorActionPreference = 'Stop'

$php    = 'C:\xampp\php\php.exe'
$mysql  = 'C:\xampp\mysql\bin\mysql.exe'
$puerto = 8099
$base   = "http://127.0.0.1:$puerto"
$correo = 'e2e.cinefilo@test.local'

$jar  = Join-Path $env:TEMP ('cinefilo_e2e_' + [guid]::NewGuid().ToString('N') + '.txt')
$out  = Join-Path $env:TEMP ('cinefilo_e2e_body_' + [guid]::NewGuid().ToString('N') + '.txt')
$body = Join-Path $env:TEMP ('cinefilo_e2e_json_' + [guid]::NewGuid().ToString('N') + '.json')

$ok = 0
$fail = 0

function Verificar([string]$nombre, $condicion, $detalle = '') {
    if ($condicion) {
        $script:ok++
        Write-Output "  [OK] $nombre"
    } else {
        $script:fail++
        Write-Output "  [FALLO] $nombre $detalle"
    }
}

function Obtener([string]$Uri) {
    $salida = & curl.exe -s -c $script:jar -b $script:jar -o $script:out -w '%{http_code}' $Uri 2>$null
    $estado = [int](("$salida" | Select-Object -Last 1))
    $contenido = ''
    if (Test-Path $script:out) { $contenido = [System.IO.File]::ReadAllText($script:out, [System.Text.Encoding]::UTF8) }
    return [pscustomobject]@{ Estado = $estado; Contenido = $contenido }
}

function EnviarJson([string]$Uri, [string]$Json, [string]$Metodo = 'POST') {
    # Se escribe sin BOM para que json_decode() de PHP no falle.
    [System.IO.File]::WriteAllText($script:body, $Json, (New-Object System.Text.UTF8Encoding($false)))
    $salida = & curl.exe -s -c $script:jar -b $script:jar -X $Metodo -H 'Content-Type: application/json' `
        -d "@$script:body" -o $script:out -w '%{http_code}' $Uri 2>$null
    $estado = [int](("$salida" | Select-Object -Last 1))
    $contenido = ''
    if (Test-Path $script:out) { $contenido = [System.IO.File]::ReadAllText($script:out, [System.Text.Encoding]::UTF8) }
    return [pscustomobject]@{ Estado = $estado; Contenido = $contenido }
}

function AJson([string]$texto) {
    try { return ($texto | ConvertFrom-Json) } catch { return $null }
}

# ---------------------------------------------------------------- servidor
$libre = -not (Test-NetConnection -ComputerName 127.0.0.1 -Port $puerto -WarningAction SilentlyContinue).TcpTestSucceeded
$procesoServidor = $null
if ($libre) {
    $procesoServidor = Start-Process -FilePath $php -ArgumentList "-S", "127.0.0.1:$puerto" `
        -WorkingDirectory (Get-Location).Path -WindowStyle Hidden -PassThru
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 400
        if ((Test-NetConnection -ComputerName 127.0.0.1 -Port $puerto -WarningAction SilentlyContinue).TcpTestSucceeded) { break }
    }
}

if (-not (Test-NetConnection -ComputerName 127.0.0.1 -Port $puerto -WarningAction SilentlyContinue).TcpTestSucceeded) {
    Write-Output "No se pudo iniciar el servidor embebido de PHP en el puerto $puerto."
    exit 1
}

try {
    Write-Output '== Vistas publicas =='
    $r = Obtener "$base/index.php"
    Verificar 'index.php responde 200' ($r.Estado -eq 200)
    Verificar 'index.php renderiza la cuadricula' ($r.Contenido -match 'cuadricula-peliculas')

    $r = Obtener "$base/detalle.php"
    Verificar 'detalle.php responde 200' ($r.Estado -eq 200)
    Verificar 'detalle.php tiene selector de cine' ($r.Contenido -match 'selector-cine')
    Verificar 'detalle.php inyecta el id de la pelicula' ($r.Contenido -match 'CINEFILO_DETALLE')

    $r = Obtener "$base/registro.php"
    Verificar 'registro.php responde 200' ($r.Estado -eq 200)
    Verificar 'registro.php tiene formulario de ingreso' ($r.Contenido -match 'formulario-ingreso')

    $r = Obtener "$base/reserva.php"
    Verificar 'reserva.php responde 200' ($r.Estado -eq 200)
    Verificar 'reserva.php embebe la funcion destacada' ($r.Contenido -match 'datos-reserva' -and $r.Contenido -match 'Resident Evil')

    $r = Obtener "$base/perfil.php"
    Verificar 'perfil.php exige sesion (302)' ($r.Estado -eq 302)

    $r = Obtener "$base/pago.php"
    Verificar 'pago.php sin orden redirige (302)' ($r.Estado -eq 302)

    Write-Output '== Endpoints JSON =='
    $r = Obtener "$base/api/sesion.php"
    $s = AJson $r.Contenido
    Verificar 'api/sesion sin usuario = no autenticado' ($s -and $s.autenticado -eq $false)

    $manana = (Get-Date).AddDays(1).ToString('yyyy-MM-dd')
    $r = Obtener "$base/api/horarios.php?pelicula_id=1&sucursal_id=3&fecha=$manana&formato=2D"
    $h = AJson $r.Contenido
    Verificar 'api/horarios devuelve la funcion 10:00 de RE' ($h -and $h.ok -and $h.horarios.Count -ge 1 -and $h.horarios[0].horario -eq '10:00:00')

    $r = Obtener "$base/api/horarios.php?pelicula_id=1&sucursal_id=3&fecha=2000-01-01&formato=2D"
    Verificar 'api/horarios rechaza fecha pasada (400)' ($r.Estado -eq 400)

    $codigo = & $mysql -uroot --batch --skip-column-names -e "SELECT id_exhibicion FROM cinefilos.exhibicion e JOIN cinefilos.pelicula p ON p.id_pelicula=e.id_pelicula WHERE p.categoria='destacada' AND e.horario='15:50:00' AND e.fecha >= CURDATE() ORDER BY e.fecha ASC LIMIT 1;"
    $exhibicionId = [int](("$codigo" | Select-Object -First 1))
    Verificar 'Exhibicion destacada futura localizada' ($exhibicionId -gt 0)

    Write-Output '== Registro y sesion =='
    $r = EnviarJson "$base/api/auth.php?accion=registro" (@{ nombre = 'Usuario E2E'; correo = $correo; clave = 'clave-e2e-123'; confirmar_clave = 'clave-e2e-123' } | ConvertTo-Json)
    $registro = AJson $r.Contenido
    Verificar 'Registro crea la cuenta' ($registro -and $registro.ok -eq $true)
    Verificar 'Registro redirige al perfil' ($registro.redirigir -eq 'perfil.php')

    $r = Obtener "$base/api/cinepoints.php"
    $cp = AJson $r.Contenido
    Verificar 'CinePoints iniciales en 0' ($cp -and $cp.puntos -eq 0)

    $r = Obtener "$base/perfil.php"
    Verificar 'perfil.php accesible con sesion' ($r.Estado -eq 200 -and $r.Contenido -match 'MIS CINEPOINTS')
    Verificar 'perfil.php inyecta datos del usuario' ($r.Contenido -match 'Usuario E2E')

    Write-Output '== Orden y pasarela =='
    $jsonOrden = @{ exhibicion_id = $exhibicionId; cantidades = @{ adulto = 1 }; asientos = @('G1') } | ConvertTo-Json -Compress
    $r = EnviarJson "$base/api/orden.php" $jsonOrden
    $orden = AJson $r.Contenido
    Verificar 'api/orden guarda la orden' ($orden -and $orden.ok -eq $true -and $orden.redirigir -eq 'pago.php')

    $r = Obtener "$base/pago.php"
    Verificar 'pago.php responde 200 con la orden' ($r.Estado -eq 200)
    Verificar 'pago.php calcula $7.38 en el servidor' ($r.Contenido -match [regex]::Escape('$7.38'))

    # Carga de diseño: enlaces CSS, banner real e insumos de js/pago.js.
    Verificar 'pago.php enlaza css/main.css y css/pago.css' ($r.Contenido -match 'css/main\.css' -and $r.Contenido -match 'css/pago\.css')
    Verificar 'pago.php usa bannerRE_peli.jpg (diseño)' ($r.Contenido -match 'bannerRE_peli\.jpg')
    Verificar 'pago.php inyecta datos-orden para js/pago.js' ($r.Contenido -match 'id="datos-orden"')

    $css1 = Obtener "$base/css/main.css"
    Verificar 'css/main.css responde 200 con contenido' ($css1.Estado -eq 200 -and $css1.Contenido.Length -gt 500)

    $css2 = Obtener "$base/css/pago.css"
    Verificar 'css/pago.css responde 200 con contenido' ($css2.Estado -eq 200 -and $css2.Contenido.Length -gt 500)

    $js1 = Obtener "$base/js/pago.js"
    Verificar 'js/pago.js responde 200' ($js1.Estado -eq 200)

    $r = Obtener "$base/api/compra.php?accion=validar-cupon&codigo=CINE2026"
    $cupon = AJson $r.Contenido
    Verificar 'Cupon CINE2026 valido' ($cupon -and $cupon.ok -eq $true -and [math]::Abs($cupon.descuento - 0.65) -lt 0.001)
    Verificar 'Totales recalculados con cupon ($6.69)' ([math]::Abs($cupon.totales.total - 6.69) -lt 0.001)

    $r = Obtener "$base/api/compra.php?accion=validar-cupon&codigo=NOEXISTE"
    $mal = AJson $r.Contenido
    Verificar 'Cupon invalido rechazado' ($mal -and $mal.ok -eq $false)

    $r = EnviarJson "$base/api/compra.php?accion=quitar-cupon" '' -Metodo 'POST'
    $quitar = AJson $r.Contenido
    Verificar 'Cupon retirado restaura $7.38' ($quitar -and $quitar.ok -and [math]::Abs($quitar.totales.total - 7.38) -lt 0.001)

    Write-Output '== Validacion estricta de pago =='
    # Digito de control incorrecto -> rechazo por Algoritmo de Luhn.
    $jsonMala = @{ metodo = 'tarjeta'; nombre = 'Usuario'; apellido = 'E2E'; email = $correo; numero = '4242424242424243'; vencimiento = '12/30'; cvv = '123' } | ConvertTo-Json -Compress
    $r = EnviarJson "$base/api/compra.php?accion=confirmar" $jsonMala
    $mala = AJson $r.Contenido
    Verificar 'Tarjeta sin digito Luhn rechazada' ($r.Estado -eq 400 -and $mala -and $mala.ok -eq $false -and $mala.mensaje -match 'Algoritmo de Luhn')

    # Menos de 15 digitos -> rechazo por longitud.
    $jsonCorta = @{ metodo = 'tarjeta'; nombre = 'Usuario'; apellido = 'E2E'; email = $correo; numero = '4242424242'; vencimiento = '12/30'; cvv = '123' } | ConvertTo-Json -Compress
    $r = EnviarJson "$base/api/compra.php?accion=confirmar" $jsonCorta
    $corta = AJson $r.Contenido
    Verificar 'Tarjeta corta rechazada' ($r.Estado -eq 400 -and $corta -and $corta.ok -eq $false)

    # Celular Yappy incompleto ("6") -> rechazo con el mensaje de 8 digitos.
    $jsonYappy = @{ metodo = 'yappy'; nombre = 'Usuario'; apellido = 'E2E'; email = $correo; numero = '6' } | ConvertTo-Json -Compress
    $r = EnviarJson "$base/api/compra.php?accion=confirmar" $jsonYappy
    $yappy = AJson $r.Contenido
    Verificar 'Yappy incompleto rechazado' ($r.Estado -eq 400 -and $yappy -and $yappy.ok -eq $false -and $yappy.mensaje -match '8 d')

    # Vencimiento fuera de vigencia -> rechazo.
    $jsonVencida = @{ metodo = 'tarjeta'; nombre = 'Usuario'; apellido = 'E2E'; email = $correo; numero = '4242424242424242'; vencimiento = '01/20'; cvv = '123' } | ConvertTo-Json -Compress
    $r = EnviarJson "$base/api/compra.php?accion=confirmar" $jsonVencida
    $vencida = AJson $r.Contenido
    Verificar 'Tarjeta vencida rechazada' ($r.Estado -eq 400 -and $vencida -and $vencida.ok -eq $false -and $vencida.mensaje -match 'vencida')

    Write-Output '== Pago y confirmacion =='
    # Carta de prueba Visa: 16 digitos validos por Luhn, vencimiento 12/30 y CVV 123.
    $jsonPago = @{ metodo = 'tarjeta'; nombre = 'Usuario'; apellido = 'E2E'; email = $correo; numero = '4242424242424242'; vencimiento = '12/30'; cvv = '123' } | ConvertTo-Json -Compress
    $r = EnviarJson "$base/api/compra.php?accion=confirmar" $jsonPago
    $pagoOk = AJson $r.Contenido
    Verificar 'Compra confirmada' ($pagoOk -and $pagoOk.ok -eq $true -and $pagoOk.redirigir -eq 'confirmar.php')

    $r = Obtener "$base/confirmar.php"
    Verificar 'confirmar.php responde 200' ($r.Estado -eq 200)
    Verificar 'Codigo de reserva CF-2026-XXXX' ($r.Contenido -match 'CF-2026-\d{4}')
    Verificar 'Asiento G1 reservado en el ticket' ($r.Contenido -match 'Fila G')
    Verificar 'Metodo Visa **** 4242' ($r.Contenido -match 'Visa \*\*\*\* 4242')

    # El asiento G1 ya quedo tomado: la orden debe rechazarse.
    $r = EnviarJson "$base/api/orden.php" $jsonOrden
    $ocupado = AJson $r.Contenido
    Verificar 'Asiento ya reservado rechazado (409/ok=false)' ($r.Estado -eq 409 -or ($ocupado -and $ocupado.ok -eq $false))

    Write-Output '== CinePoints y sesion =='
    $r = Obtener "$base/api/cinepoints.php"
    $cp2 = AJson $r.Contenido
    Verificar 'CinePoints acreditados (+15 tarjeta)' ($cp2 -and $cp2.puntos -eq 15)
    Verificar 'Historial con la compra' ($cp2 -and $cp2.historial.Count -eq 1 -and $cp2.historial[0].puntos -eq 15)

    $r = Obtener "$base/api/auth.php?action=logout"
    Verificar 'Logout redirige (302)' ($r.Estado -eq 302)

    $r = Obtener "$base/api/sesion.php"
    $s2 = AJson $r.Contenido
    Verificar 'Sesion cerrada' ($s2 -and $s2.autenticado -eq $false)

    $r = Obtener "$base/perfil.php"
    Verificar 'perfil.php de nuevo protegido (302)' ($r.Estado -eq 302)

    Write-Output '== Manejo de errores =='
    $r = EnviarJson "$base/api/orden.php" (@{ exhibicion_id = 999999; cantidades = @{ adulto = 1 }; asientos = @('G1') } | ConvertTo-Json -Compress)
    Verificar 'Orden con funcion inexistente = 404' ($r.Estado -eq 404)

    $r = EnviarJson "$base/api/auth.php?accion=login" (@{ correo = 'nadie@existe.test'; clave = 'incorrecta' } | ConvertTo-Json -Compress)
    $login = AJson $r.Contenido
    Verificar 'Login invalido rechazado (401)' ($r.Estado -eq 401 -and $login.ok -eq $false)

} finally {
    # ---------------------------------------------------------- limpieza
    & $mysql -uroot -e "USE cinefilos; DELETE r FROM reserva r INNER JOIN boleto b ON b.id_boleto=r.id_boleto INNER JOIN cliente c ON c.id_cliente=b.id_cliente WHERE c.correo='$correo'; DELETE b FROM boleto b INNER JOIN cliente c ON c.id_cliente=b.id_cliente WHERE c.correo='$correo'; DELETE FROM cliente WHERE correo='$correo';"

    if ($procesoServidor) {
        Stop-Process -Id $procesoServidor.Id -Force -ErrorAction SilentlyContinue
    }
    Remove-Item $jar, $out, $body -Force -ErrorAction SilentlyContinue
}

Write-Output ''
Write-Output "Resultado E2E: $ok comprobaciones, $fail fallos."
exit $(if ($fail -eq 0) { 0 } else { 1 })
