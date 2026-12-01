package ir.callbell.voicetest

internal fun ConversationalAssistant.processTranscript(
    transcript: String,
    nowMs: Long = System.currentTimeMillis()
): ConversationTurn {
    val sessionId = lastSessionId.orEmpty()
    return processTranscript(transcript, sessionId, nowMs)
}
