package com.socialclub.plugins.biometrics

import android.content.Context
import android.hardware.biometrics.BiometricManager
import android.hardware.biometrics.BiometricPrompt
import android.os.CancellationSignal
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject
import java.util.UUID
import java.util.concurrent.atomic.AtomicBoolean
import java.util.concurrent.atomic.AtomicReference

object SocialClubBiometricsFunctions {
    private const val EVENT = "SocialClub\\Biometrics\\Events\\Completed"
    private const val AUTHENTICATORS = BiometricManager.Authenticators.BIOMETRIC_WEAK
    private val activePrompt = AtomicReference<CancellationSignal?>(null)

    private fun available(context: Context): Boolean {
        return try {
            context.getSystemService(BiometricManager::class.java)
                ?.canAuthenticate(AUTHENTICATORS) == BiometricManager.BIOMETRIC_SUCCESS
        } catch (_: SecurityException) {
            false
        }
    }

    class Available(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return BridgeResponse.success(mapOf("available" to available(context), "type" to "biometric"))
        }
    }

    class Prompt(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
                ?: return BridgeResponse.error("INVALID_CHALLENGE", "Falta el identificador de autenticación.")
            try {
                UUID.fromString(id)
            } catch (_: IllegalArgumentException) {
                return BridgeResponse.error("INVALID_CHALLENGE", "El identificador de autenticación no es válido.")
            }
            if (activity.isFinishing || activity.isDestroyed || !available(activity)) {
                return BridgeResponse.error("UNAVAILABLE", "Configura la biometría en tu dispositivo para continuar.")
            }
            val signal = CancellationSignal()
            if (!activePrompt.compareAndSet(null, signal)) {
                return BridgeResponse.error("BUSY", "Ya hay una autenticación en curso.")
            }
            val completed = AtomicBoolean(false)
            fun finish(success: Boolean) {
                if (completed.compareAndSet(false, true)) {
                    activePrompt.compareAndSet(signal, null)
                    val payload = JSONObject().put("id", id).put("success", success).toString()
                    NativeActionCoordinator.dispatchEvent(activity, EVENT, payload)
                }
            }
            activity.runOnUiThread {
                try {
                    BiometricPrompt.Builder(activity)
                        .setTitle("1824 Social Club")
                        .setDescription("Inicia sesión con tus datos biométricos.")
                        .setAllowedAuthenticators(AUTHENTICATORS)
                        .setConfirmationRequired(true)
                        .setNegativeButton("Cancelar", activity.mainExecutor) { _, _ -> finish(false) }
                        .build()
                        .authenticate(signal, activity.mainExecutor, object : BiometricPrompt.AuthenticationCallback() {
                            override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                                finish(true)
                            }

                            override fun onAuthenticationError(errorCode: Int, errString: CharSequence) {
                                finish(false)
                            }
                        })
                } catch (_: Exception) {
                    finish(false)
                }
            }
            return BridgeResponse.success(mapOf("launched" to true))
        }
    }
}
