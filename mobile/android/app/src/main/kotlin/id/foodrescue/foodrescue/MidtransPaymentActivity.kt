package id.foodrescue.foodrescue

import android.annotation.SuppressLint
import android.app.Activity
import android.content.Intent
import android.graphics.Color
import android.graphics.Typeface
import android.net.Uri
import android.os.Bundle
import android.view.Gravity
import android.view.View
import android.view.ViewGroup
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.TextView

class MidtransPaymentActivity : Activity() {
    private lateinit var webView: WebView
    private lateinit var progressBar: ProgressBar

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        val paymentUrl = intent.getStringExtra(EXTRA_URL).orEmpty()
        val titleText = intent.getStringExtra(EXTRA_TITLE).orEmpty().ifBlank { "Pembayaran Midtrans" }

        if (paymentUrl.isBlank()) {
            setResult(RESULT_CANCELED)
            finish()
            return
        }

        val density = resources.displayMetrics.density
        fun dp(value: Int): Int = (value * density).toInt()

        val root = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setBackgroundColor(Color.WHITE)
            layoutParams = ViewGroup.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
            )
        }

        // Top bar
        val topBar = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
            setBackgroundColor(Color.parseColor("#14532D"))
            setPadding(dp(12), dp(36), dp(12), dp(12))
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
            )
        }

        val closeBtn = Button(this).apply {
            text = "Tutup"
            setTextColor(Color.WHITE)
            textSize = 13f
            setBackgroundColor(Color.TRANSPARENT)
            setOnClickListener {
                setResult(RESULT_OK)
                finish()
            }
        }

        val titleView = TextView(this).apply {
            text = titleText
            setTextColor(Color.WHITE)
            textSize = 15f
            setTypeface(null, Typeface.BOLD)
            setPadding(dp(8), 0, dp(8), 0)
            layoutParams = LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f)
        }

        topBar.addView(titleView)
        topBar.addView(closeBtn)

        progressBar = ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal).apply {
            isIndeterminate = false
            max = 100
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                dp(3)
            )
        }

        webView = WebView(this).apply {
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                0,
                1f
            )
            settings.javaScriptEnabled = true
            settings.domStorageEnabled = true
            settings.loadWithOverviewMode = true
            settings.useWideViewPort = true
            settings.mixedContentMode = WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE

            webChromeClient = object : WebChromeClient() {
                override fun onProgressChanged(view: WebView?, newProgress: Int) {
                    progressBar.progress = newProgress
                    progressBar.visibility = if (newProgress >= 100) View.GONE else View.VISIBLE
                }
            }

            webViewClient = object : WebViewClient() {
                override fun shouldOverrideUrlLoading(view: WebView?, request: WebResourceRequest?): Boolean {
                    val uri = request?.url ?: return false
                    return handleUri(uri)
                }
            }
        }

        root.addView(topBar)
        root.addView(progressBar)
        root.addView(webView)
        setContentView(root)

        webView.loadUrl(paymentUrl)
    }

    private fun handleUri(uri: Uri): Boolean {
        val url = uri.toString()
        val scheme = uri.scheme?.lowercase().orEmpty()

        // Close WebView automatically when Midtrans redirects back to FoodRescue finish URL
        if (url.contains("/orders") && (url.contains("localhost") || url.contains("10.0.2.2") || url.contains("127.0.0.1"))) {
            setResult(RESULT_OK)
            finish()
            return true
        }

        // Handle e-wallet deep links (gojek://, shopeeid://, etc.) safely
        if (scheme != "http" && scheme != "https") {
            try {
                startActivity(Intent(Intent.ACTION_VIEW, uri))
            } catch (_: Exception) {
                // Ignore if target e-wallet app is not installed on emulator
            }
            return true
        }

        return false
    }

    @Deprecated("Deprecated in Java")
    override fun onBackPressed() {
        if (this::webView.isInitialized && webView.canGoBack()) {
            webView.goBack()
        } else {
            setResult(RESULT_OK)
            finish()
        }
    }

    override fun onDestroy() {
        if (this::webView.isInitialized) {
            webView.destroy()
        }
        super.onDestroy()
    }

    companion object {
        const val EXTRA_URL = "payment_url"
        const val EXTRA_TITLE = "payment_title"
    }
}
