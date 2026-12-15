import SwiftUI

struct HomeView: View {
    @EnvironmentObject var authVM: AuthViewModel
    @EnvironmentObject var evalVM: EvaluationViewModel
    @State private var showNewEvaluation = false
    
    private var patientName: String {
        authVM.currentUser?.perfil?.nombreCompleto ?? authVM.currentUser?.name ?? "Paciente"
    }
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 20) {
                    // Header / Saludo con Avatar
                    headerCard
                    
                    // Tarjeta Hero de Autoexamen ABCDE
                    startEvaluationCard
                    
                    // Historial reciente de evaluaciones
                    recentEvaluationsSection
                    
                    // Guía ABCDE visual
                    preventionTipsSection
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle("Inicio")
            .navigationBarTitleDisplayMode(.large)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    ProfileAvatarButton()
                }
            }
            .sheet(isPresented: $showNewEvaluation) {
                ABCDEEvaluationView()
            }
        }
    }
    
    // MARK: - Subviews
    
    private var headerCard: some View {
        HStack(spacing: 14) {
            Image("MelascanLogo")
                .resizable()
                .scaledToFit()
                .frame(width: 48, height: 48)
            
            VStack(alignment: .leading, spacing: 3) {
                Text("Hola, \(patientName)")
                    .font(.title3)
                    .fontWeight(.bold)
                    .foregroundColor(AppTheme.primaryDark)
                HStack(spacing: 6) {
                    Circle()
                        .fill(AppTheme.accent)
                        .frame(width: 7, height: 7)
                    Text("Monitoreo dermatológico activo")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
            }
            Spacer()
            
            if let skin = authVM.currentUser?.perfil?.colorPiel {
                HStack(spacing: 5) {
                    Circle()
                        .fill(PhototypeCatalog.skinColor(for: skin))
                        .frame(width: 14, height: 14)
                        .overlay(Circle().stroke(Color.black.opacity(0.18), lineWidth: 0.8))
                    Text(skin)
                        .font(.caption2)
                        .fontWeight(.bold)
                        .foregroundColor(AppTheme.primaryDark)
                }
                .padding(.horizontal, 10)
                .padding(.vertical, 6)
                .background(AppTheme.primaryLight)
                .clipShape(Capsule())
            }
        }
        .padding(16)
        .clinicalCard()
    }
    
    private var startEvaluationCard: some View {
        VStack(alignment: .leading, spacing: 16) {
            HStack(alignment: .top) {
                VStack(alignment: .leading, spacing: 6) {
                    Text("TRIAJE DERMATOLÓGICO")
                        .font(.caption2)
                        .fontWeight(.bold)
                        .tracking(1.1)
                        .foregroundColor(.white.opacity(0.8))
                    
                    Text("Autoexamen ABCDE")
                        .font(.title2)
                        .fontWeight(.heavy)
                        .foregroundColor(.white)
                    
                    Text("Evalúa lunares o manchas en segundos y registra su evolución para tu dermatólogo.")
                        .font(.subheadline)
                        .foregroundColor(.white.opacity(0.9))
                }
                Spacer()
                ZStack {
                    Circle()
                        .fill(Color.white.opacity(0.18))
                        .frame(width: 58, height: 58)
                    Image(systemName: "camera.viewfinder")
                        .font(.system(size: 30, weight: .semibold))
                        .foregroundColor(.white)
                }
            }
            
            // Pasos visuales
            HStack(spacing: 8) {
                stepPill(icon: "camera.fill", text: "1. Foto")
                stepPill(icon: "checklist", text: "2. ABCDE")
                stepPill(icon: "waveform.path.ecg", text: "3. Riesgo")
            }
            
            Button {
                evalVM.resetForm(
                    defaultSkin: authVM.currentUser?.perfil?.colorPiel ?? "Trigueña",
                    defaultHair: authVM.currentUser?.perfil?.colorCabello ?? "Negro",
                    defaultName: patientName
                )
                showNewEvaluation = true
            } label: {
                HStack(spacing: 8) {
                    Image(systemName: "plus.circle.fill")
                    Text("Iniciar Nueva Evaluación")
                        .fontWeight(.bold)
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 15)
                .background(Color.white)
                .foregroundColor(AppTheme.primaryDark)
                .cornerRadius(14)
                .shadow(color: .black.opacity(0.12), radius: 5, x: 0, y: 2)
            }
        }
        .padding(20)
        .background(AppTheme.heroGradient)
        .cornerRadius(22)
        .shadow(color: AppTheme.primary.opacity(0.28), radius: 14, x: 0, y: 7)
    }
    
    private func stepPill(icon: String, text: String) -> some View {
        HStack(spacing: 5) {
            Image(systemName: icon)
                .font(.caption2)
            Text(text)
                .font(.caption2)
                .fontWeight(.bold)
        }
        .padding(.horizontal, 10)
        .padding(.vertical, 5)
        .background(Color.white.opacity(0.16))
        .foregroundColor(.white)
        .clipShape(Capsule())
    }
    
    private var recentEvaluationsSection: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack {
                Image(systemName: "clock.arrow.circlepath")
                    .foregroundColor(AppTheme.primary)
                Text("Evaluaciones Recientes")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
                Spacer()
                if !evalVM.evaluationHistory.isEmpty {
                    Text("\(evalVM.evaluationHistory.count) total")
                        .font(.caption)
                        .fontWeight(.semibold)
                        .foregroundColor(.secondary)
                }
            }
            
            if evalVM.evaluationHistory.isEmpty {
                HStack(spacing: 12) {
                    Image(systemName: "doc.text.magnifyingglass")
                        .font(.title2)
                        .foregroundColor(AppTheme.primary)
                    Text("Aún no tienes evaluaciones registradas. Inicia tu primer autoexamen arriba.")
                        .font(.subheadline)
                        .foregroundColor(.secondary)
                }
                .padding(16)
                .frame(maxWidth: .infinity, alignment: .leading)
                .clinicalCard()
            } else {
                ForEach(evalVM.evaluationHistory.prefix(3)) { item in
                    let riskColor = AppTheme.riskColor(for: item.nivelRiesgo ?? "Bajo")
                    HStack(spacing: 12) {
                        RoundedRectangle(cornerRadius: 3)
                            .fill(riskColor)
                            .frame(width: 4, height: 42)
                        
                        if let img = item.uiImage {
                            Image(uiImage: img)
                                .resizable()
                                .scaledToFill()
                                .frame(width: 46, height: 46)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                        } else {
                            Image(systemName: "waveform.path.ecg")
                                .font(.title3)
                                .foregroundColor(AppTheme.primary)
                                .frame(width: 46, height: 46)
                                .background(AppTheme.primaryLight)
                                .clipShape(RoundedRectangle(cornerRadius: 12))
                        }
                        
                        VStack(alignment: .leading, spacing: 3) {
                            Text(item.ubicacionAnatomica)
                                .font(.subheadline)
                                .fontWeight(.bold)
                                .foregroundColor(.primary)
                            if let date = item.createdAt {
                                Text(date.formatted(date: .abbreviated, time: .shortened))
                                    .font(.caption)
                                    .foregroundColor(.secondary)
                            }
                        }
                        
                        Spacer()
                        
                        RiskBadgeView(level: item.nivelRiesgo ?? "Bajo", score: item.puntajeTotal)
                    }
                    .padding(14)
                    .clinicalCard(cornerRadius: 16)
                }
            }
        }
    }
    
    private var preventionTipsSection: some View {
        VStack(alignment: .leading, spacing: 14) {
            HStack {
                Image(systemName: "shield.lefthalf.filled")
                    .foregroundColor(AppTheme.accent)
                Text("Guía Rápida: Regla ABCDE")
                    .font(.headline)
                    .foregroundColor(AppTheme.primaryDark)
            }
            
            VStack(spacing: 12) {
                tipRow(letter: "A", title: "Asimetría", desc: "La mitad del lunar no coincide con la otra.")
                Divider()
                tipRow(letter: "B", title: "Bordes irregulares", desc: "Contornos borrosos, dentados o poco definidos.")
                Divider()
                tipRow(letter: "C", title: "Color variado", desc: "Tonalidades marrón, negro, rojizo o blanco.")
                Divider()
                tipRow(letter: "D", title: "Diámetro > 6mm", desc: "Tamaño superior al borrador de un lápiz.")
                Divider()
                tipRow(letter: "E", title: "Evolución activa", desc: "Cambio de tamaño, forma, picazón o sangrado.")
            }
            .padding(16)
            .clinicalCard()
        }
    }
    
    private func tipRow(letter: String, title: String, desc: String) -> some View {
        HStack(alignment: .center, spacing: 12) {
            Text(letter)
                .font(.subheadline)
                .fontWeight(.heavy)
                .foregroundColor(.white)
                .frame(width: 30, height: 30)
                .background(AppTheme.accentGradient)
                .clipShape(Circle())
            
            VStack(alignment: .leading, spacing: 2) {
                Text(title)
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .foregroundColor(AppTheme.primaryDark)
                Text(desc)
                    .font(.caption)
                    .foregroundColor(.secondary)
            }
            Spacer()
        }
    }
}
