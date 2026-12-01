package ir.callbell.voicetest

import android.app.ActivityManager
import android.content.Context
import android.os.Debug
import android.os.Process
import java.util.concurrent.Executors
import java.util.concurrent.ScheduledFuture
import java.util.concurrent.TimeUnit
import java.util.concurrent.atomic.AtomicInteger

class MemoryPeakSampler(context: Context) {
    private val activityManager =
        context.applicationContext.getSystemService(Context.ACTIVITY_SERVICE) as ActivityManager
    private val peakPssKb = AtomicInteger(0)
    private val executor = Executors.newSingleThreadScheduledExecutor()
    private var samplingTask: ScheduledFuture<*>? = null

    fun start() {
        peakPssKb.set(0)
        sample()
        samplingTask?.cancel(false)
        samplingTask = executor.scheduleAtFixedRate(
            { sample() },
            SAMPLE_INTERVAL_MS,
            SAMPLE_INTERVAL_MS,
            TimeUnit.MILLISECONDS
        )
    }

    fun stop(): Int {
        sample()
        samplingTask?.cancel(false)
        samplingTask = null
        return peakPssKb.get()
    }

    fun close() {
        samplingTask?.cancel(true)
        executor.shutdownNow()
    }

    private fun sample() {
        val info = activityManager.getProcessMemoryInfo(intArrayOf(Process.myPid()))
            .firstOrNull() ?: return
        val pss = info.totalPss
        while (true) {
            val current = peakPssKb.get()
            if (pss <= current || peakPssKb.compareAndSet(current, pss)) return
        }
    }

    companion object {
        private const val SAMPLE_INTERVAL_MS = 100L
    }
}
