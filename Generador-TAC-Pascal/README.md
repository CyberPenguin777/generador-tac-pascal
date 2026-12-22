# Procesamiento de una expresión de Pascal

El [analizador semántico](analizador_semantico/core/) comprueba las declaraciones y los tipos de los operandos. El [generador](generador_tac/tac-generator/) asigna nombres temporales a los resultados parciales y conserva el orden de las instrucciones en [InstructionList.php](generador_tac/tac-generator/output/InstructionList.php).

Para seguir un caso, abre los [ejercicios](generador_tac/Ejercicios/) y localiza una expresión con más de una operación. Después de [ejecutar el simulador](../README.md), identifica dónde se usa cada resultado temporal.

[Arquitectura del generador](generador_tac/Arquitectura_TAC.md)
