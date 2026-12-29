import Foundation
import LocalAuthentication

enum SocialClubBiometricsFunctions {
    @MainActor private static var activeContext: LAContext?
    private static let event = "SocialClub\\Biometrics\\Events\\Completed"

    class Available: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let context = LAContext()
            var error: NSError?
            let available = context.canEvaluatePolicy(.deviceOwnerAuthenticationWithBiometrics, error: &error)
            let type: String
            switch context.biometryType {
            case .faceID: type = "face"
            case .touchID: type = "touch"
            default: type = "biometric"
            }
            return BridgeResponse.success(data: ["available": available, "type": type])
        }
    }

    class Prompt: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            guard let id = parameters["id"] as? String, UUID(uuidString: id) != nil else {
                return BridgeResponse.error(code: "INVALID_CHALLENGE", message: "El identificador de autenticación no es válido.")
            }
            DispatchQueue.main.async {
                guard SocialClubBiometricsFunctions.activeContext == nil else {
                    LaravelBridge.shared.send?(SocialClubBiometricsFunctions.event, ["id": id, "success": false])
                    return
                }
                let context = LAContext()
                context.localizedCancelTitle = "Cancelar"
                context.localizedFallbackTitle = ""
                var error: NSError?
                guard context.canEvaluatePolicy(.deviceOwnerAuthenticationWithBiometrics, error: &error) else {
                    LaravelBridge.shared.send?(SocialClubBiometricsFunctions.event, ["id": id, "success": false])
                    return
                }
                SocialClubBiometricsFunctions.activeContext = context
                context.evaluatePolicy(.deviceOwnerAuthenticationWithBiometrics,
                                       localizedReason: "Inicia sesión en 1824 Social Club.") { success, _ in
                    DispatchQueue.main.async {
                        if SocialClubBiometricsFunctions.activeContext === context {
                            SocialClubBiometricsFunctions.activeContext = nil
                        }
                        LaravelBridge.shared.send?(SocialClubBiometricsFunctions.event, ["id": id, "success": success])
                    }
                }
            }
            return BridgeResponse.success(data: ["launched": true])
        }
    }
}
