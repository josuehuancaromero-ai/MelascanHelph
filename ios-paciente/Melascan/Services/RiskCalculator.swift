import Foundation

struct RiskCalculationResult {
    let puntajeBase: Double
    let factorClinico: Double
    let factorFototipo: Double
    let puntajeTotal: Double
    let nivelRiesgo: String // "Bajo", "Moderado", "Alto"
    let descripcion: String
    let recomendaciones: [String]
}

struct RiskCalculator {
    static func calcular(evaluation: Evaluation) -> RiskCalculationResult {
        // 1. Puntaje base (Regla ABCDE: 0 a 5 pts)
        let puntajeBase = Double(
            evaluation.asimetria +
            evaluation.bordes +
            evaluation.color +
            evaluation.diametro +
            evaluation.evolucion
        )
        
        // 2. Factores clínicos complementarios
        var factorClinico = 0.0
        if evaluation.sintomasAlarma == 1 {
            factorClinico += 0.5 // Síntomas activos: dolor, picazón o sangrado
        }
        if evaluation.antecedentesFamiliares == 1 {
            factorClinico += 0.5 // Antecedentes familiares de melanoma
        }
        if ["Cabeza / Cuello", "Torso / Espalda"].contains(evaluation.ubicacionAnatomica) {
            factorClinico += 0.5 // Zonas de mayor fotoexposición acumulada
        }
        
        // 3. Ponderación por fototipos
        var factorFototipo = 0.0
        let colorPiel = evaluation.colorPiel.lowercased()
        let colorCabello = evaluation.colorCabello.lowercased()
        
        let esPielMuyClara = colorPiel.contains("muy clara") || colorPiel.contains("blanca")
        let esCabelloRubioPelirrojo = colorCabello.contains("rubio") || colorCabello.contains("pelirrojo")
        let esPielTriguena = colorPiel.contains("trigueña") || colorPiel.contains("intermedia")
        let esCabelloCastanoClaro = colorCabello.contains("castaño claro") || colorCabello.contains("castaño") || colorCabello.contains("marrón")
        
        if esPielMuyClara && esCabelloRubioPelirrojo {
            factorFototipo = 1.5
        } else if esPielTriguena || esCabelloCastanoClaro {
            factorFototipo = 0.5
        }
        
        // 4. Puntuación final acotada de 1.0 a 5.0
        let puntajeTotal = min(5.0, max(1.0, puntajeBase + factorFototipo + factorClinico))
        
        let nivelRiesgo: String
        let descripcion: String
        let recomendaciones: [String]
        
        if puntajeTotal >= 4.0 {
            nivelRiesgo = "Alto"
            descripcion = "Se detectan múltiples signos de sospecha clínica según la regla ABCDE y factores de riesgo."
            recomendaciones = [
                "Agenda una cita con un dermatólogo a la brevedad.",
                "Evita la exposición solar directa sobre la lesión.",
                "No intentes manipular ni raspar la zona afectada.",
                "Lleva este registro y las fotos a tu consulta médica."
            ]
        } else if puntajeTotal >= 2.0 {
            nivelRiesgo = "Moderado"
            descripcion = "Existen algunos rasgos atípicos que ameritan seguimiento y valoración profesional preventiva."
            recomendaciones = [
                "Programa un chequeo dermatológico de rutina.",
                "Realiza un seguimiento fotográfico cada 4 a 6 semanas.",
                "Usa protector solar SPF 50+ diariamente.",
                "Consulta de inmediato si notas sangrado o crecimiento rápido."
            ]
        } else {
            nivelRiesgo = "Bajo"
            descripcion = "La lesión presenta características predominantemente benignas y bajo índice de sospecha."
            recomendaciones = [
                "Continúa el autoexamen de la piel una vez al mes.",
                "Mantén buenos hábitos de fotoprotección solar.",
                "Registra cualquier cambio en la sección de seguimiento fotográfico."
            ]
        }
        
        return RiskCalculationResult(
            puntajeBase: puntajeBase,
            factorClinico: factorClinico,
            factorFototipo: factorFototipo,
            puntajeTotal: puntajeTotal,
            nivelRiesgo: nivelRiesgo,
            descripcion: descripcion,
            recomendaciones: recomendaciones
        )
    }
}
