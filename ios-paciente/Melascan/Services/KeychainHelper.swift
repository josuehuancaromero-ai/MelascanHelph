import Foundation
import Security

enum KeychainHelper {
    private static let service = "com.melascan.patient.auth"
    private static let tokenAccount = "bearer_token"
    private static let biometricTokenAccount = "biometric_quick_token"
    private static let biometricNameKey = "melascan_patient_biometric_name"
    
    static func saveToken(_ token: String) {
        saveString(token, account: tokenAccount)
    }
    
    static func getToken() -> String? {
        getString(account: tokenAccount)
    }
    
    static func deleteToken() {
        deleteItem(account: tokenAccount)
    }
    
    // MARK: - Token Biométrico para Entrada Rápida con Face ID
    
    static func saveBiometricToken(_ token: String, userName: String) {
        saveString(token, account: biometricTokenAccount)
        UserDefaults.standard.set(userName, forKey: biometricNameKey)
    }
    
    static func getBiometricToken() -> String? {
        getString(account: biometricTokenAccount)
    }
    
    static func getBiometricUserName() -> String? {
        guard getBiometricToken() != nil else { return nil }
        return UserDefaults.standard.string(forKey: biometricNameKey)
    }
    
    static func deleteBiometricToken() {
        deleteItem(account: biometricTokenAccount)
        UserDefaults.standard.removeObject(forKey: biometricNameKey)
    }
    
    // MARK: - Primitivas Keychain
    
    private static func saveString(_ value: String, account: String) {
        guard let data = value.data(using: .utf8) else { return }
        deleteItem(account: account)
        
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecValueData as String: data,
            kSecAttrAccessible as String: kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly
        ]
        SecItemAdd(query as CFDictionary, nil)
    }
    
    private static func getString(account: String) -> String? {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account,
            kSecReturnData as String: true,
            kSecMatchLimit as String: kSecMatchLimitOne
        ]
        var result: AnyObject?
        let status = SecItemCopyMatching(query as CFDictionary, &result)
        guard status == errSecSuccess, let data = result as? Data else { return nil }
        return String(data: data, encoding: .utf8)
    }
    
    private static func deleteItem(account: String) {
        let query: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,
            kSecAttrService as String: service,
            kSecAttrAccount as String: account
        ]
        SecItemDelete(query as CFDictionary)
    }
}
