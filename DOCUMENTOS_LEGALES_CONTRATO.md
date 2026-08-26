# 📄 Documentos legales del contrato de arrendamiento

Guía de referencia sobre los documentos que se generan y firman por cada contrato de arrendamiento de maquinaria/herramienta, y por qué cada uno importa. Todos se generan desde la tarjeta **"Documentos a Imprimir"** en la vista de cada contrato (`/contratos/{id}`).

## Los 4 documentos

| # | Documento | Quién firma | Plantilla |
|---|---|---|---|
| 1 | **Contrato de Arrendamiento** | Arrendador, Arrendatario, Deudor Solidario | `docus/CONTRATO_ARRENDAMIENTO_MAQUINARIA.docx` |
| 2 | **Acta de Entrega Técnica e Inventario** | Quien recibe el equipo | `docus/ACTA_DE_ENTREGA_TECNICA.docx` |
| 3 | **Pagaré en Blanco** | Arrendatario y Deudor Solidario | `docus/PAGARE.docx` |
| 4 | **Carta de Instrucciones** | Arrendatario y Deudor Solidario | `docus/CARTA_DE_INSTRUCCIONES.docx` |

**Regla operativa: los 4 se firman siempre, antes de entregar el equipo.** Ninguno reemplaza a los otros — funcionan como un solo paquete de protección legal.

## Por qué importa cada uno

### 1. Contrato de Arrendamiento
Define la obligación: quién arrienda, qué se arrienda, por cuánto, y por cuánto tiempo (fijo o indefinido). Incluye al **Deudor Solidario**, quien renuncia al "beneficio de excusión" (Art. 1571 C.C.) — es decir, FORALV puede cobrarle a él directamente sin tener que agotar primero al arrendatario.

### 2. Acta de Entrega Técnica e Inventario
El contrato la incorpora textualmente como *"parte integral e indivisible"*. Cumple dos funciones:

- **Prueba el estado de entrega.** Detalla qué equipos, cantidades y en qué condición se entregan. Si el equipo vuelve dañado, el Acta es la línea base para determinar qué daño es responsabilidad del cliente y qué es desgaste normal ya existente. Sin ella, es su palabra contra la tuya.
- **Habilita el mérito ejecutivo.** El contrato cita el **Artículo 422 del Código General del Proceso**: el contrato *junto con* el Acta firmada constituye "título ejecutivo". Esto significa que, si el cliente no paga o no devuelve el equipo, FORALV puede ir directo a un **proceso ejecutivo** (embargo) ante un juez civil, sin necesidad de un juicio ordinario largo para probar primero que existe la deuda. **Sin el Acta firmada, se pierde ese atajo legal.**

### 3. Pagaré en Blanco
Título valor de garantía firmado por el arrendatario y el deudor solidario, **sin el monto diligenciado**. Un pagaré en blanco es legal en Colombia (Art. 622 del Código de Comercio), pero solo si existe una carta de instrucciones que autorice cómo llenarlo — por eso siempre va acompañado del documento #4.

### 4. Carta de Instrucciones
Autoriza expresamente a FORALV a diligenciar el pagaré en blanco con el monto real adeudado (canon pendiente, o valor de reposición si el equipo se pierde o daña), **siguiendo exactamente los criterios que ella misma establece**.

- **Sin esta carta**, llenar el pagaré después sería impugnable legalmente — el cliente podría alegar que se le puso un monto arbitrario.
- **Con ella**, cuando el cliente incumple, FORALV puede diligenciar el pagaré con el monto correcto y usarlo directamente para cobro ejecutivo, sin necesidad de que el cliente coopere.

## En resumen

- El **Contrato** define la obligación.
- El **Acta** la respalda con evidencia física verificable y habilita el cobro ejecutivo rápido si se incumple.
- El **Pagaré + Carta** dan una vía de cobro legal inmediata si el cliente no paga o daña/pierde el equipo, sin depender de un juicio ordinario.

Los 4 juntos son lo que permite a FORALV recuperar dinero o equipos por la vía legal sin depender de la buena voluntad del cliente.

## Cómo generarlos desde el sistema

Desde `/contratos/{id}`, en la tarjeta **"Documentos a Imprimir"**:

1. **Contrato** — genera el `.docx` con los datos del cliente, equipos y valor. En contratos indefinidos, el valor mostrado es el abono inicial (sobre los días estimados) y la fecha de entrega es una fecha estimada, ambos sujetos a liquidación cuando el cliente devuelve el equipo.
2. **Acta** — lista de equipos entregados con su estado.
3. **Pagaré** — se genera en blanco intencionalmente (sin monto), tal como exige su naturaleza legal.
4. **Carta** — carta de instrucciones para el pagaré anterior.

Los cuatro documentos generados quedan también registrados en la tabla `documentos_generados` y guardados en `storage/documentos/`.
