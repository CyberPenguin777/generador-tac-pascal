# Generador de código de tres direcciones para Pascal

Una expresión como `a + b * c` se divide en operaciones sencillas. El generador guarda primero el producto en una variable temporal y después lo suma a `a`. Así se puede seguir el orden de evaluación que emplea un compilador.

[Probar el generador de código](https://generador-tac-pascal.onrender.com/)

Tras un periodo de inactividad, Render puede tardar cerca de un minuto en iniciar la aplicación. Deja la pestaña abierta mientras carga.

[![Compilación de un programa Pascal en el simulador](capturas/compilacion-pascal.png)](https://generador-tac-pascal.onrender.com/)

[Ver el ejemplo en modo claro](capturas/modo-claro.png)

## Primera compilación

Abre el simulador y pulsa **Compilar**. Elige **Completo** para ver la salida. Al seleccionar una instrucción, el editor resalta la línea de Pascal que la originó. Varias instrucciones pueden corresponder a una sola línea.

Para estudiar el orden de las operaciones, importa el [ejercicio 1](Generador-TAC-Pascal/generador_tac/Ejercicios/ejercicio_01.pas) y avanza con **Adelante**. Compara tu recorrido con la [salida comentada](Generador-TAC-Pascal/README.md).

El simulador genera código intermedio. Los controles recorren las instrucciones en el orden en que aparecen, incluso si un salto omitiría algunas al ejecutar el programa. Si aparece un error semántico, corrígelo antes de interpretar el resultado.

## Ejecución local

Con PHP 8 instalado, ejecuta este comando desde la raíz del repositorio.

```sh
php -S 127.0.0.1:8000 -t Generador-TAC-Pascal
```

Abre [el simulador local](http://127.0.0.1:8000/). La pestaña **Manual** incluye un ejemplo con una compra y permite guardar la guía en PDF.

## Documentación técnica

La [guía de transformación](Generador-TAC-Pascal/generador_tac/Tabla_Transformacion_AST_TAC.md) relaciona cada construcción de Pascal con su salida. Para modificar el generador, consulta las [notas de mantenimiento](Generador-TAC-Pascal/generador_tac/PROJECT_BRAIN.md).

## Equipo Penguin

| Integrante | Participación |
| --- | --- |
| Pedro Cauich Pat | Lógica del servidor y generación de código |
| Brenda Chan Xooc | Interfaz y experiencia de uso |
| Danneshe Corona Noh | Pruebas de diagnóstico |
| Karla Cristina Pat Canche | Documentación técnica y manual de usuario |

Lenguajes y Autómatas II, grupo 6.º C del Instituto Tecnológico Superior de Valladolid. Docente José Leonel Pech May.

Copyright 2026, Equipo Penguin.
