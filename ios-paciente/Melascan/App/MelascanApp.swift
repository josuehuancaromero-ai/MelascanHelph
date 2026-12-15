import SwiftUI

@main
struct MelascanApp: App {
    @StateObject private var authVM = AuthViewModel()
    @StateObject private var evalVM = EvaluationViewModel()
    @StateObject private var evolutionVM = EvolutionViewModel()
    @StateObject private var apptVM = AppointmentsViewModel()
    @State private var showSplash = true
    
    init() {
        PatientNotificationManager.shared.configure()
    }
    
    var body: some Scene {
        WindowGroup {
            ZStack {
                Group {
                    if !authVM.isAuthenticated {
                        LoginView()
                    } else if authVM.needsProfileCompletion {
                        CompleteProfileView()
                    } else {
                        MainTabView()
                    }
                }
                .environmentObject(authVM)
                .environmentObject(evalVM)
                .environmentObject(evolutionVM)
                .environmentObject(apptVM)
                
                if showSplash {
                    SplashScreenView {
                        showSplash = false
                    }
                    .zIndex(1)
                }
            }
            .onAppear {
                if let userId = authVM.currentUser?.id {
                    syncUserContext(userId: userId)
                }
            }
            .onChange(of: authVM.currentUser?.id) { _, newUserId in
                if let userId = newUserId {
                    syncUserContext(userId: userId)
                }
            }
        }
    }
    
    private func syncUserContext(userId: Int) {
        evolutionVM.configureForUser(userId: userId)
        evalVM.configureForUser(userId: userId, evolutionVM: evolutionVM)
        apptVM.configureForUser(userId: userId)
    }
}

// MARK: - Splash Screen Minimalista con Fondo Blanco (Estilo Spotify)

struct SplashScreenView: View {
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
