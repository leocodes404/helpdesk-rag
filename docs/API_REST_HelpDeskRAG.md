# Documentación de API REST / JSON — HelpDesk RAG v3.0.0

Especificación técnica de los endpoints JSON y CSV expuestos por **HelpDesk RAG** (Laravel 12 MVC + MySQL + Pipeline RAG con Google Gemini API).

---

## Convenciones generales

- **URL base local (Laragon / Artisan):** `http://127.0.0.1:8000`
- **URL base en hosting compartido:** `https://<dominio>/<subcarpeta>` (todas las rutas son relativas al despliegue).
- **Formato de intercambio:** JSON (`application/json; charset=UTF-8`), excepto la exportación experimental (`text/csv; charset=UTF-8` con BOM).
- **Cabeceras recomendadas en peticiones JSON:**
  ```http
  Accept: application/json
  Content-Type: application/json
  X-Requested-With: XMLHttpRequest
  X-CSRF-TOKEN: <token_csrf_de_sesion>
  ```
- **Autenticación y RBAC:** Los endpoints bajo `/panel/*` requieren sesión autenticada (`auth`), usuario en estado `Activo` y validación estricta de rol mediante el middleware `rol`. Los endpoints `POST` validan el token CSRF.
- **Integridad de respuestas IA:** Ante fallos reales de Google Gemini API (cuota, red, clave inválida o timeout), el servidor devuelve un código HTTP de error estructurado y nunca genera respuestas simuladas.

---

## Tabla global de códigos HTTP

| Código | Significado | Cuándo ocurre en HelpDesk RAG |
|---|---|---|
| `200` | OK | Operación completada correctamente (JSON o descarga CSV). |
| `400` | Bad Request | Parámetros incompletos o formato de correo inválido en consulta pública, o solicitud rechazada por Gemini API. |
| `401` | Unauthorized | Petición JSON a `/panel/*` sin sesión iniciada. |
| `403` | Forbidden | Rol no autorizado por middleware RBAC o técnico intentando operar/consultar un ticket no asignado a su cuenta. |
| `404` | Not Found | Ticket o recurso inexistente, o combinación código + correo sin coincidencia en seguimiento público. |
| `409` | Conflict | Intento de modificar un veredicto humano ya registrado en `EvaluacionesIA` (inmutabilidad CU-13). |
| `419` | Page Expired | Token CSRF ausente o expirado en una petición `POST`. |
| `422` | Unprocessable Entity | Error de validación de campos, estado de ticket no elegible para triaje o `GEMINI_API_KEY` sin configurar/inválida. |
| `429` | Too Many Requests | Cuota o límite de tasa excedido en Google Gemini API. |
| `502` | Bad Gateway | Error de red, SSL, clave rechazada, modelo inexistente o JSON malformado devuelto por Gemini API. |
| `503` | Service Unavailable | Servicio externo de Gemini API o base de datos MySQL temporalmente no disponible. |
| `504` | Gateway Timeout | La consulta a Google Gemini API superó el tiempo límite configurado (25 s). |

---

## 1. Consulta pública de ticket

### `GET /api/tickets/consultar`

Consulta el estado actual, técnico asignado, diagnóstico/solución y línea de tiempo histórica de un ticket sin requerir autenticación, validando la coincidencia exacta entre código y correo del solicitante.

- **Autenticación:** Pública (sin sesión).
- **Parámetros Query String:**
  - `codigo_ticket` *(string, obligatorio)*: Código único del ticket (ej. `TCK-0005`). También acepta alias `codigo`.
  - `correo` *(string, obligatorio)*: Correo institucional registrado del solicitante.

#### Ejemplo de petición
```http
GET /api/tickets/consultar?codigo_ticket=TCK-0005&correo=valeria.rojas%40institucion.edu.pe HTTP/1.1
Accept: application/json
```

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "ticket": {
    "codigo_ticket": "TCK-0005",
    "nombre_solicitante": "Valeria Rojas",
    "tecnico_asignado": "Juan Álvarez",
    "servicio_afectado": "Redes y Conectividad",
    "categoria": "Sin acceso a Wi-Fi / eduroam",
    "estado": "En Atención",
    "prioridad": "Alta",
    "titulo": "Sin conexión a red eduroam en Pabellón B",
    "descripcion": "El equipo obtiene IP 169.254.x.x al conectarse a eduroam.",
    "created_at": "2026-04-10 09:15:00",
    "fecha_cierre": null,
    "diagnostico_tecnico": null,
    "solucion_aplicada": null,
    "historial": [
      {
        "estado_anterior": null,
        "estado_nuevo": "Registrado",
        "comentario_cambio": "Registro inicial de la incidencia desde el portal web",
        "usuario": "Valeria Rojas",
        "hora_creacion": "2026-04-10 09:15:00"
      }
    ]
  }
}
```

#### Errores posibles
- `400`: Campos vacíos o correo con formato inválido.
- `404`: No existe coincidencia para ese código y correo.

---

## 2. Asistente RAG para atención técnica (TOTO)

### `POST /panel/ia/recomendar`

Ejecuta el pipeline completo en modo `con_rag`: anonimiza PII (`[CORREO_OCULTO]`, `[TELEFONO_OCULTO]`, `[ID_OCULTO]`, `[SOLICITANTE]`), recupera hasta 3 artículos activos de `BaseConocimiento` (`FULLTEXT` → `LIKE` → categoría), consulta Google Gemini API y persiste la traza con latencia real en `EvaluacionesIA`.

- **Autenticación y RBAC:** Sesión activa + roles `Tecnico` o `Administrador`. Un `Tecnico` solo puede consultar tickets asignados a su propia cuenta (`403` en caso contrario).
- **Body JSON:**
  ```json
  {
    "ticket_id": 5,
    "consulta_adicional": "El usuario reporta IP 169.254 en Windows 11"
  }
  ```
  - `ticket_id` *(int, obligatorio)*: ID del ticket en `Tickets`.
  - `consulta_adicional` *(string, opcional, máx. 500 caracteres)*: Contexto técnico complementario.

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "data": {
    "evaluacion_id": 12,
    "modo_evaluacion": "con_rag",
    "servicio_sugerido": "Redes y Conectividad",
    "categoria_sugerida": "Sin acceso a Wi-Fi / eduroam",
    "prioridad_sugerida": "Alta",
    "posible_causa": "Perfil eduroam desactualizado o fallo de concesión DHCP.",
    "pasos_solucion": [
      "Olvidar la red eduroam y reconectar con PEAP/MSCHAPv2.",
      "Ejecutar ipconfig /release e ipconfig /renew."
    ],
    "fuentes_citadas": ["KB-05"],
    "fuentes_recuperadas": [
      {
        "id": 5,
        "codigo": "KB-05",
        "titulo": "Solución de problemas de conexión a Wi-Fi institucional eduroam",
        "tipo_recurso": "procedimiento",
        "version": 1,
        "nivel_recuperacion": "fulltext"
      }
    ],
    "modelo_ia": "gemini-3.5-flash-lite",
    "latencia_ms": 842,
    "decision_tecnico": "pendiente"
  }
}
```

#### Errores posibles
- `403`, `404`, `422`, `429`, `502`, `503`, `504`.

---

## 3. Veredicto humano inmutable sobre evaluación IA

### `POST /panel/ia/evaluaciones/{evaluacion}/decision`

Registra la decisión del técnico sobre una recomendación generada por TOTO. Una vez registrada (`aceptada`, `modificada` o `descartada`), queda bloqueada de forma inmutable.

- **Autenticación y RBAC:** Sesión activa + roles `Tecnico` o `Administrador`. El técnico debe ser autor de la evaluación o técnico asignado al ticket.
- **Parámetro de ruta:** `evaluacion` *(int)*: ID en `EvaluacionesIA`.
- **Body JSON:**
  ```json
  {
    "decision": "aceptada"
  }
  ```
  Valores permitidos: `aceptada`, `modificada`, `descartada`.

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "evaluacion_id": 12,
  "decision": "aceptada",
  "mensaje": "Veredicto humano registrado de forma inmutable en EvaluacionesIA."
}
```

#### Errores posibles
- `403`: Evaluación perteneciente a otro técnico.
- `409`: El veredicto ya fue registrado previamente (inmutable).
- `422`: Valor de `decision` fuera de catálogo.

---

## 4. Clasificación asistida IA en triaje

### `POST /panel/ia/clasificar`

Solicita sugerencia de servicio, categoría, prioridad SLA y posible causa para tickets en estado `Registrado`, devolviendo además los IDs coincidentes del catálogo para preselección asistida (nunca asigna ni guarda cambios automáticamente).

- **Autenticación y RBAC:** Sesión activa + roles `Supervisor` o `Administrador`.
- **Body JSON:**
  ```json
  {
    "ticket_id": 3
  }
  ```

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "data": {
    "evaluacion_id": 15,
    "modo_evaluacion": "con_rag",
    "servicio_sugerido": "Plataformas Académicas",
    "categoria_sugerida": "Error en Aula Virtual o Matrícula",
    "prioridad_sugerida": "Crítica",
    "id_servicio_sugerido": 4,
    "id_categoria_sugerida": 8,
    "id_prioridad_sugerida": 4,
    "posible_causa": "Conflicto de sesión SSO o tamaño de archivo superior al límite permitido.",
    "pasos_solucion": ["Limpiar cookies del dominio académico y reintentar acceso."],
    "fuentes_citadas": ["KB-09"],
    "fuentes_recuperadas": [],
    "modelo_ia": "gemini-3.5-flash-lite",
    "latencia_ms": 790,
    "decision_tecnico": "pendiente"
  }
}
```

#### Errores posibles
- `403`, `404`, `422` (incluye intento sobre ticket que no está en estado `Registrado`), `429`, `502`, `503`, `504`.

---

## 5. Ejecución de caso experimental (`sin_rag` vs. `con_rag`)

### `POST /panel/experimento/casos/{caso}/ejecutar`

Ejecuta un caso del conjunto experimental (`CasosExperimento`) en modo `sin_rag`, `con_rag` o `ambos`, registra las evaluaciones en `EvaluacionesIA` y devuelve las métricas agregadas actualizadas.

- **Autenticación y RBAC:** Sesión activa + roles `Supervisor` o `Administrador`.
- **Parámetro de ruta:** `caso` *(int)*: ID en `CasosExperimento`.
- **Body JSON:**
  ```json
  {
    "modo": "ambos"
  }
  ```
  Valores permitidos: `ambos` (por defecto), `sin_rag`, `con_rag`.

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "caso_id": 1,
  "codigo_caso": "EXP-001",
  "evaluaciones": {
    "sin_rag": {
      "id": 21,
      "modo_evaluacion": "sin_rag",
      "servicio_sugerido": "Redes y Conectividad",
      "categoria_sugerida": "Sin acceso a Wi-Fi / eduroam",
      "prioridad_sugerida": "Alta",
      "clasificacion_correcta": true,
      "latencia_ms": 620
    },
    "con_rag": {
      "id": 22,
      "modo_evaluacion": "con_rag",
      "servicio_sugerido": "Redes y Conectividad",
      "categoria_sugerida": "Sin acceso a Wi-Fi / eduroam",
      "prioridad_sugerida": "Alta",
      "clasificacion_correcta": true,
      "fuentes_citadas": ["KB-05"],
      "latencia_ms": 815
    }
  },
  "metricas": {
    "total_casos": 50,
    "casos_ambos_ejecutados": 1,
    "casos_ambos_calificados": 0
  }
}
```

#### Errores posibles
- `403`, `404`, `422`, `429`, `502`, `503`, `504`.

---

## 6. Calificación de rúbrica experimental (fidelidad y alucinación)

### `POST /panel/experimento/evaluaciones/{evaluacion}/calificar`

Registra la evaluación manual del investigador sobre una corrida experimental (`id_caso_experimento IS NOT NULL`). Calcula automáticamente `es_fiel = cumple_manual && sin_alucinacion && resuelve_caso`.

- **Autenticación y RBAC:** Sesión activa + roles `Supervisor` o `Administrador`.
- **Parámetro de ruta:** `evaluacion` *(int)*: ID en `EvaluacionesIA`.
- **Body JSON:**
  ```json
  {
    "cumple_manual": true,
    "sin_alucinacion": true,
    "resuelve_caso": true,
    "decision_tecnico": "aceptada",
    "comentario_evaluador": "Cita KB-05 correctamente y respeta los parámetros institucionales."
  }
  ```

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "evaluacion": {
    "id": 22,
    "cumple_manual": true,
    "sin_alucinacion": true,
    "resuelve_caso": true,
    "es_fiel": true,
    "decision_tecnico": "aceptada"
  },
  "metricas": {},
  "mensaje": "Calificación de rúbrica guardada correctamente."
}
```

#### Errores posibles
- `403`, `404`, `422` (si la evaluación no pertenece a un caso experimental o faltan campos).

---

## 7. Exportación de resultados experimentales en CSV

### `GET /panel/experimento/exportar-csv`

Descarga el consolidado de las últimas corridas `sin_rag` y `con_rag` de los 50 casos experimentales en formato CSV con BOM UTF-8 (compatible directo con Microsoft Excel y análisis estadístico).

- **Autenticación y RBAC:** Sesión activa + roles `Supervisor` o `Administrador`.
- **Respuesta `200 OK`:**
  - `Content-Type: text/csv; charset=UTF-8`
  - `Content-Disposition: attachment; filename="resultados_experimento_helpdesk_rag.csv"`
  - Columnas exportadas: `codigo_caso`, `servicio_esperado`, `categoria_esperada`, `prioridad_esperada`, `articulo_esperado`, `modo_evaluacion`, `categoria_sugerida`, `prioridad_sugerida`, `clasificacion_correcta`, `fuentes_citadas`, `latencia_ms`, `cumple_manual`, `sin_alucinacion`, `resuelve_caso`, `es_fiel`, `decision_tecnico`, `modelo_ia`, `fecha`.

---

## 8. Mini-chat guía interactivo de TOTO

### `POST /api/toto/chat`

Orienta a visitantes y usuarios autenticados sobre cómo utilizar la plataforma **HelpDesk RAG** según su rol real (verificado en servidor mediante `auth()->user()`) y la vista actual, utilizando Google Gemini API (`gemini-3.5-flash-lite`) con anonimización PII previa.

> **Nota sobre trazabilidad:** Este endpoint **NO registra filas en `EvaluacionesIA`** para no alterar las métricas operativas del panel ni los resultados del módulo experimental de 50 casos.

- **Autenticación y seguridad:** Accesible tanto en zona pública (`Invitado`) como autenticado (`Solicitante`, `Tecnico`, `Supervisor`, `Administrador`), con protección **CSRF obligatoria** y **Rate Limit estricto de 10 mensajes por minuto** por usuario o IP.
- **Aislamiento por rol:** Para `Invitado` y `Solicitante`, nunca se consultan ni inyectan artículos internos de `BaseConocimiento` ni se devuelven acciones hacia módulos internos del panel. Para `Tecnico`, `Supervisor` y `Administrador`, puede recuperar hasta 2 artículos vigentes como apoyo rápido.
- **Body JSON:**
  ```json
  {
    "mensaje": "¿Cómo registro un ticket con captura?",
    "vista": "inicio",
    "historial": [
      { "emisor": "usuario", "texto": "Hola TOTO" },
      { "emisor": "toto", "texto": "¡Hola! ¿En qué sección te ayudo hoy?" }
    ]
  }
  ```
  - `mensaje` *(string, obligatorio, 2 a 400 caracteres)*: Pregunta del usuario.
  - `vista` *(string, opcional, máx. 60 caracteres)*: Vista o módulo actual (ej. `inicio`, `ticket`, `seguimiento`, `panel:modulo-tecnico`).
  - `historial` *(array, opcional, máx. 6 elementos)*: Turnos recientes `{ emisor: "usuario"|"toto", texto: "..." }`.

#### Respuesta `200 OK`
```json
{
  "ok": true,
  "exito": true,
  "codigo": 200,
  "respuesta": "Pulsa 'Registrar Ticket', completa tus datos y el servicio en el Paso 1, describe la falla en el Paso 2 y adjunta una imagen o PDF de hasta 5 MB. Al finalizar guarda tu código TCK-XXXX.",
  "accion": {
    "url": "http://127.0.0.1:8000/ticket",
    "texto": "Ir a Registrar Ticket",
    "modulo": null
  },
  "fuentes_citadas": [],
  "modelo_ia": "gemini-3.5-flash-lite",
  "latencia_ms": 510
}
```

#### Respuesta `429 Too Many Requests` (Rate Limit > 10 mensajes/min)
```json
{
  "ok": false,
  "exito": false,
  "codigo": 429,
  "error_tipo": "validacion",
  "segundos_restantes": 42,
  "mensaje": "Has enviado demasiadas consultas seguidas a TOTO. Espera 42 segundos para continuar."
}
```

#### Errores posibles
- `419`: Token CSRF ausente o expirado.
- `422`: Mensaje vacío, menor a 2 caracteres, mayor a 400 caracteres o `GEMINI_API_KEY` sin configurar.
- `429`: Límite de 10 mensajes por minuto excedido o cuota externa de Gemini API.
- `502` / `503` / `504`: Error de red, respuesta malformada, servicio no disponible o timeout en Gemini API (sin respuestas simuladas).

