import SwiftUI
import MapKit
import CoreLocation

class HospitalLocationManager: NSObject, ObservableObject, CLLocationManagerDelegate {
    private let manager = CLLocationManager()
    @Published var userCoordinate: CLLocationCoordinate2D?
    @Published var authorizationDenied = false
    
    override init() {
        super.init()
        manager.delegate = self
        manager.desiredAccuracy = kCLLocationAccuracyHundredMeters
    }
    
    func requestLocation() {
        manager.requestWhenInUseAuthorization()
        manager.requestLocation()
    }
    
    func locationManager(_ manager: CLLocationManager, didUpdateLocations locations: [CLLocation]) {
        if let loc = locations.first {
            DispatchQueue.main.async {
                self.userCoordinate = loc.coordinate
            }
        }
    }
    
    func locationManager(_ manager: CLLocationManager, didFailWithError error: Error) {
        DispatchQueue.main.async {
            if self.userCoordinate == nil {
                self.userCoordinate = CLLocationCoordinate2D(latitude: -17.3895, longitude: -66.1568)
            }
        }
    }
    
    func locationManagerDidChangeAuthorization(_ manager: CLLocationManager) {
        if manager.authorizationStatus == .denied || manager.authorizationStatus == .restricted {
            DispatchQueue.main.async {
                self.authorizationDenied = true
            }
        }
    }
}

struct NearbyHospitalsView: View {
    @EnvironmentObject var apptVM: AppointmentsViewModel
    @StateObject private var locationManager = HospitalLocationManager()
    
    @State private var selectedSection = 0 // 0 = Especialistas, 1 = Hospitales
    @State private var doctorForBooking: MobileDoctorDTO? = nil
    
    @State private var hospitals: [NearbyHospitalDTO] = []
    @State private var isLoading = false
    @State private var errorMessage: String?
    @State private var cameraPosition: MapCameraPosition = .region(
        MKCoordinateRegion(
            center: CLLocationCoordinate2D(latitude: -17.3895, longitude: -66.1568),
            span: MKCoordinateSpan(latitudeDelta: 0.08, longitudeDelta: 0.08)
        )
    )
    
    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    // Selector: Especialistas Disponibles vs Hospitales
                    Picker("Apartado", selection: $selectedSection) {
                        Text("Especialistas (\(apptVM.availableDoctors.count))").tag(0)
                        Text("Hospitales (\(hospitals.count))").tag(1)
                    }
                    .pickerStyle(.segmented)
                    
                    if selectedSection == 0 {
                        specialistsSection
                    } else {
                        hospitalsSection
                    }
                }
                .padding()
            }
            .background(AppTheme.background)
            .navigationTitle(selectedSection == 0 ? "Especialistas" : "Hospitales")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .topBarTrailing) {
                    ProfileAvatarButton()
                }
            }
            .refreshable {
                await apptVM.refresh()
                loadNearbyHospitals()
            }
            .onAppear {
                locationManager.requestLocation()
                loadNearbyHospitals()
                Task { await apptVM.refresh() }
            }
            .onChange(of: locationManager.userCoordinate?.latitude) { _, _ in
                if let coord = locationManager.userCoordinate {
                    cameraPosition = .region(
                        MKCoordinateRegion(
                            center: coord,
                            span: MKCoordinateSpan(latitudeDelta: 0.08, longitudeDelta: 0.08)
                        )
                    )
                    loadNearbyHospitals()
                }
            }
            .sheet(item: $doctorForBooking) { doc in
                BookAppointmentView(preselectedDoctorId: doc.id)
            }
        }
    }
    
    // MARK: - Apartado 1: Especialistas Disponibles
    
    private var specialistsSection: some View {
        VStack(spacing: 14) {
            HStack(spacing: 12) {
                ZStack {
                    Circle()
                        .fill(AppTheme.primaryLight)
                        .frame(width: 48, height: 48)
                    Image(systemName: "stethoscope")
                        .font(.title3)
                        .foregroundColor(AppTheme.primary)
                }
                VStack(alignment: .leading, spacing: 3) {
                    Text("Especialistas Disponibles")
                        .font(.headline)
                        .foregroundColor(AppTheme.primaryDark)
                    Text("Médicos verificados y autorizados para atención dermatológica")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
            }
            .padding(16)
            .clinicalCard()
            
            if apptVM.availableDoctors.isEmpty {
                VStack(spacing: 10) {
                    Image(systemName: "person.crop.circle.badge.clock")
                        .font(.system(size: 36))
                        .foregroundColor(AppTheme.primary.opacity(0.6))
                    Text("No hay especialistas disponibles en este momento.")
                        .font(.subheadline)
                        .foregroundColor(.secondary)
                }
                .padding(28)
                .frame(maxWidth: .infinity)
                .clinicalCard()
            } else {
                ForEach(apptVM.availableDoctors) { doc in
                    specialistCard(doc)
                }
            }
        }
    }
    
    private func specialistCard(_ doc: MobileDoctorDTO) -> some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(spacing: 12) {
                ZStack {
                    Circle()
                        .fill(AppTheme.heroGradient)
                        .frame(width: 48, height: 48)
                    Text(String(doc.name.prefix(1)).uppercased())
                        .font(.headline)
                        .fontWeight(.heavy)
                        .foregroundColor(.white)
                }
                
                VStack(alignment: .leading, spacing: 3) {
                    Text(doc.name)
                        .font(.subheadline)
                        .fontWeight(.bold)
                        .foregroundColor(AppTheme.primaryDark)
                    Text(doc.specialty)
                        .font(.caption)
                        .fontWeight(.semibold)
                        .foregroundColor(AppTheme.primary)
                    HStack(spacing: 10) {
                        if let city = doc.city, !city.isEmpty {
                            Label(city, systemImage: "mappin.and.ellipse")
                        }
                        if let mod = doc.modality, !mod.isEmpty {
                            Label(mod.capitalized, systemImage: "video.fill")
                        }
                    }
                    .font(.caption2)
                    .foregroundColor(.secondary)
                }
                Spacer()
                
                Text("Disponible")
                    .font(.caption2)
                    .fontWeight(.bold)
                    .padding(.horizontal, 9)
                    .padding(.vertical, 4)
                    .background(AppTheme.riskLow.opacity(0.14))
                    .foregroundColor(AppTheme.riskLow)
                    .clipShape(Capsule())
            }
            
            Button {
                doctorForBooking = doc
            } label: {
                HStack(spacing: 6) {
                    Image(systemName: "calendar.badge.plus")
                    Text("Agendar Cita con este Especialista")
                        .fontWeight(.bold)
                }
                .font(.caption)
                .frame(maxWidth: .infinity)
                .padding(.vertical, 10)
                .background(AppTheme.primaryLight)
                .foregroundColor(AppTheme.primaryDark)
                .cornerRadius(10)
            }
        }
        .padding(14)
        .clinicalCard(cornerRadius: 16)
    }
    
    // MARK: - Apartado 2: Hospitales Cercanos
    
    private var hospitalsSection: some View {
        VStack(spacing: 16) {
            HStack(spacing: 12) {
                ZStack {
                    Circle()
                        .fill(AppTheme.primaryLight)
                        .frame(width: 48, height: 48)
                    Image(systemName: "cross.vial.fill")
                        .font(.title3)
                        .foregroundColor(AppTheme.primary)
                }
                VStack(alignment: .leading, spacing: 3) {
                    Text("Hospitales con Dermatología")
                        .font(.headline)
                        .foregroundColor(AppTheme.primaryDark)
                    Text("Centros médicos verificados en Cochabamba")
                        .font(.caption)
                        .foregroundColor(.secondary)
                }
                Spacer()
                Button {
                    loadNearbyHospitals()
                } label: {
                    Image(systemName: "location.fill")
                        .padding(10)
                        .background(AppTheme.primary)
                        .foregroundColor(.white)
                        .clipShape(Circle())
                }
            }
            .padding(16)
            .clinicalCard()
            
            Map(position: $cameraPosition) {
                if let coord = locationManager.userCoordinate {
                    Annotation("Mi ubicación", coordinate: coord) {
                        ZStack {
                            Circle().fill(AppTheme.primary).frame(width: 18, height: 18)
                            Circle().stroke(.white, lineWidth: 3).frame(width: 18, height: 18)
                        }
                    }
                }
                ForEach(hospitals) { hospital in
                    Annotation(hospital.nombre, coordinate: CLLocationCoordinate2D(latitude: hospital.latitud, longitude: hospital.longitud)) {
                        VStack(spacing: 2) {
                            Image(systemName: "cross.case.fill")
                                .font(.caption)
                                .padding(6)
                                .background(AppTheme.riskHigh)
                                .foregroundColor(.white)
                                .clipShape(Circle())
                        }
                    }
                }
            }
            .frame(height: 230)
            .cornerRadius(18)
            .overlay(RoundedRectangle(cornerRadius: 18).stroke(AppTheme.subtleBorder, lineWidth: 1))
            
            if isLoading {
                ProgressView("Buscando centros cercanos...")
                    .padding()
            } else if let error = errorMessage {
                Text(error)
                    .font(.caption)
                    .foregroundColor(AppTheme.riskHigh)
                    .padding()
            } else if hospitals.isEmpty {
                Text("Presiona el botón de ubicación para consultar hospitales cercanos.")
                    .font(.subheadline)
                    .foregroundColor(.secondary)
                    .padding()
            } else {
                ForEach(hospitals) { hospital in
                    hospitalCard(hospital)
                }
            }
        }
    }
    
    private func hospitalCard(_ hospital: NearbyHospitalDTO) -> some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Text(hospital.nombre)
                    .font(.subheadline)
                    .fontWeight(.bold)
                    .foregroundColor(AppTheme.primaryDark)
                Spacer()
                if let dist = hospital.distancia_km {
                    Text(String(format: "%.1f km", dist))
                        .font(.caption2)
                        .fontWeight(.bold)
                        .padding(.horizontal, 8)
                        .padding(.vertical, 4)
                        .background(AppTheme.primaryLight)
                        .foregroundColor(AppTheme.primary)
                        .clipShape(Capsule())
                }
            }
            
            if let dir = hospital.direccion, !dir.isEmpty {
                Label(dir, systemImage: "mappin.and.ellipse")
                    .font(.caption)
                    .foregroundColor(.secondary)
            }
            if let tel = hospital.telefono, !tel.isEmpty {
                Label(tel, systemImage: "phone.fill")
                    .font(.caption)
                    .foregroundColor(AppTheme.primary)
            }
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .clinicalCard(cornerRadius: 16)
    }
    
    private func loadNearbyHospitals() {
        let lat = locationManager.userCoordinate?.latitude ?? -17.3895
        let lng = locationManager.userCoordinate?.longitude ?? -66.1568
        isLoading = true
        errorMessage = nil
        
        Task {
            do {
                let list = try await APIService.shared.fetchNearbyHospitals(lat: lat, lng: lng)
                await MainActor.run {
                    self.hospitals = list
                    self.isLoading = false
                }
            } catch {
                await MainActor.run {
                    self.errorMessage = error.localizedDescription
                    self.isLoading = false
                }
            }
        }
    }
}
