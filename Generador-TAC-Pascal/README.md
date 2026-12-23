# Cómo leer una expresión en código de tres direcciones

En el [ejercicio 1](generador_tac/Ejercicios/ejercicio_01.pas), la línea 4 combina dos cálculos independientes.

```pascal
resultado := (a + b) * c - (d / e);
```

Importa el archivo en el [simulador](../README.md) y pulsa **Compilar**. Al elegir **Completo** aparece esta salida.

```text
main:
BeginFunc
t1 = a + b
t2 = d / e
t3 = t1 * c
t4 = t3 - t2
resultado = t4
End
```

La multiplicación necesita el valor de `t1`. En cambio, la división puede calcularse sin conocer la suma. Por eso el generador guarda el cociente en `t2` antes de multiplicar por `c`.

Selecciona `t4 = t3 - t2`. El editor resalta la expresión original. La resta conserva el orden de los operandos aunque el cociente se haya calculado antes que el producto.

El ejercicio deja las variables sin inicializar para mostrar la traducción de la fórmula. Para comprobar un resultado numérico, asigna valores antes de la línea 4 y evita que `e` valga cero.

## Lecturas relacionadas

| Pregunta | Documento |
| --- | --- |
| ¿Cómo se decide qué operación emitir primero? | [Orden de evaluación](generador_tac/Arquitectura_TAC.md) |
| ¿Dónde se prepara la salida para el navegador? | [Implementación en PHP](generador_tac/Arquitectura_Software_TAC.md) |
| ¿Cómo se traduce una llamada? | [Correspondencia entre nodos e instrucciones](generador_tac/Tabla_Transformacion_AST_TAC.md) |
| ¿Qué conviene probar después de un cambio? | [Mantenimiento](generador_tac/PROJECT_BRAIN.md) |
