import Foundation

struct AdminLoginResponse: Codable {
    let token: String?
    let data: AdminUser
}

struct AdminOverviewResponse: Codable {
    let data: AdminOverviewData
}

struct AdminActionResponse: Codable {
    let message: String?
}

struct AdminAPIError: Codable {
    let message: String?
}

class AdminAPIService: ObservableObject {
    static let shared = AdminAPIService()
    
    @Published var baseURL: String = {
        #if DEBUG
        if let saved = UserDefaults.standard.string(forKey: "melascan_admin_api_url"),
           !saved.isEmpty,
           !saved.contains("192.168.0.232") {
            return saved
        }
        return "http://192.168.1.9:8000"
        #else
        return "https://api.melascan.com"
        #endif
    }() {
        didSet {
            UserDefaults.standard.set(baseURL, forKey: "melascan_admin_api_url")
        }
    }
    @Published var isBackendOnline: Bool = false
    @Published var recentServerURLs: [String] = {
        let key = "melascan_admin_recent_urls"
        let defaults = [
            "https://tri-walked-senators-prince.trycloudflare.com",
            "http://172.20.10.3:8000",
            "http://10.7.2.107:8000"
        ]
        let saved = UserDefaults.standard.stringArray(forKey: key) ?? []
        var merged = saved
        for item in defaults where !merged.contains(item) {
            merged.append(item)
        }
        return merged
    }()
    
    func selectServerURL(_ raw: String) {
        let cleaned = raw
            .trimmingCharacters(in: .whitespacesAndNewlines)
            .trimmingCharacters(in: CharacterSet(charactersIn: "/"))
        guard !cleaned.isEmpty else { return }
        baseURL = cleaned
        var list = recentServerURLs.filter { $0 != cleaned }
        list.insert(cleaned, at: 0)
        if list.count > 6 { list = Array(list.prefix(6)) }
        recentServerURLs = list
        UserDefaults.standard.set(list, forKey: "melascan_admin_recent_urls")
    }
    
    private let candidateURLs: [String] = {
        #if DEBUG
        return [
            "http://10.7.2.107:8000",
            "http://172.20.10.3:8000",
            "http://192.168.1.9:8000",
            "http://MacBook-Air-Jhoshuas.local:8000",
            "http://127.0.0.1:8081"
        ]
        #else
        return ["https://api.melascan.com"]
        #endif
    }()
    
    func request(
        path: String,
        method: String = "GET",
        body: [String: Any]? = nil,
        requiresAuth: Bool = true
    ) async throws -> Data {
        var urlsToTry = [baseURL]
        for candidate in candidateURLs where !urlsToTry.contains(candidate) {
            urlsToTry.append(candidate)
        }
        
        for base in urlsToTry {
            guard let url = URL(string: "\(base)\(path)") else { continue }
            var req = URLRequest(url: url)
            req.httpMethod = method
            req.timeoutInterval = 2.5
            req.setValue("application/json", forHTTPHeaderField: "Accept")
            req.setValue("application/json", forHTTPHeaderField: "Content-Type")
            
            if requiresAuth, let token = KeychainHelper.getToken() {
                req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
            }
            
            if let body = body {
                req.httpBody = try JSONSerialization.data(withJSONObject: body)
            }
            
            do {
                let (data, response) = try await URLSession.shared.data(for: req)
                guard let http = response as? HTTPURLResponse else { continue }
                
                if (200...299).contains(http.statusCode) {
                    await MainActor.run {
                        if !self.baseURL.hasPrefix("https://") {
                            self.baseURL = base
                        }
                        self.isBackendOnline = true
                    }
                    return data
                } else {
                    let apiErr = try? JSONDecoder().decode(AdminAPIError.self, from: data)
                    // Si otro servicio ajeno en localhost devuelve 501/404 HTML sin JSON de Laravel, probar la siguiente URL
                    if apiErr?.message == nil && (http.statusCode == 501 || http.statusCode == 404) {
                        continue
                    }
                    await MainActor.run {
                        self.baseURL = base
                        self.isBackendOnline = true
                    }
                    if http.statusCode == 401 && requiresAuth {
                        KeychainHelper.deleteToken()
                        NotificationCenter.default.post(name: NSNotification.Name("AdminSessionExpired"), object: nil)
                    }
                    throw NSError(
                        domain: "AdminAPI",
                        code: http.statusCode,
                        userInfo: [NSLocalizedDescriptionKey: apiErr?.message ?? "Error HTTP \(http.statusCode)"]
                    )
                }
            } catch let err as NSError where err.domain == "AdminAPI" {
                throw err
            } catch {
                continue
            }
        }
        await MainActor.run {
            self.isBackendOnline = false
        }
        throw NSError(
            domain: "AdminAPI",
            code: -1004,
            userInfo: [NSLocalizedDescriptionKey: "No se pudo conectar con el servidor de Melascan."]
        )
    }
}
