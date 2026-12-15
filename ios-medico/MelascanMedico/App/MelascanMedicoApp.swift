import SwiftUI

@main
struct MelascanMedicoApp: App {
    @StateObject private var portalVM = DoctorPortalViewModel()
    @State private var showSplash = true
    
    init() {
        DoctorNotificationManager.shared.configure()
    }
    
    var body: some Scene {
        WindowGroup {
            ZStack {
                Group {
                    if !portalVM.isAuthenticated {
                        SpecialistAuthView()
                    } else if !portalVM.isBiometricUnlocked {
                        VStack(spacing: 18) {
                            Image("MelascanLogo")
                                .resizable()
                                .scaledToFit()
                                .frame(width: 72, height: 72)
                            Image(systemName: "faceid")
                                .font(.system(size: 40))
                                .foregroundColor(DoctorTheme.primary)
                            Text("Portal Médico Protegido")
                                .font(.title3)
                                .fontWeight(.bold)
                                .foregroundColor(DoctorTheme.ink)
                            Text("Verifica tu identidad para acceder a los expedientes clínicos.")
                                .font(.subheadline)
                                .foregroundColor(.secondary)
                                .multilineTextAlignment(.center)
                                .padding(.horizontal)
                            Button("Desbloquear con Face ID") {
                                Task { await portalVM.unlockWithBiometrics() }
                            }
                            .buttonStyle(.borderedProminent)
                            .tint(DoctorTheme.primary)
                        }
                        .frame(maxWidth: .infinity, maxHeight: .infinity)
                        .background(DoctorTheme.background)
                    } else {
                        DoctorMainTabView()
                    }
                }
                .environmentObject(portalVM)
                
                if showSplash {
                    DoctorSplashScreenView {
                        showSplash = false
                    }
                    .zIndex(1)
                }
            }
        }
    }
}

// MARK: - Splash Screen Minimalista Médico con Fondo Blanco (Estilo Spotify)

struct DoctorSplashScreenView: View {
    var onFinished: () -> Void
    
    @State private var logoScale: CGFloat = 0.82
    @State private var logoOpacity: Double = 0.0
    @State private var containerOpacity: Double = 1.0
    
    var body: some View {
        ZStack {
            Color.white
                .ignoresSafeArea()
            
            Image("MelascanLogo")
                .resizable()
                .scaledToFit()
                .frame(width: 132, height: 132)
                .shadow(color: Color(red: 0.04, green: 0.31, blue: 0.38).opacity(0.14), radius: 18, x: 0, y: 6)
                .scaleEffect(logoScale)
                .opacity(logoOpacity)
        }
        .opacity(containerOpacity)
        .onAppear {
            withAnimation(.spring(response: 0.58, dampingFraction: 0.78)) {
                logoScale = 1.0
                logoOpacity = 1.0
            }
            
            DispatchQueue.main.asyncAfter(deadline: .now() + 1.25) {
                withAnimation(.easeInOut(duration: 0.35)) {
                    logoScale = 1.08
                    containerOpacity = 0.0
                }
                DispatchQueue.main.asyncAfter(deadline: .now() + 0.35) {
                    onFinished()
                }
            }
        }
    }
}
