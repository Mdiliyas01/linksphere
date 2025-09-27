import React, { useState, useEffect } from 'react'
import { BarChart3, TrendingUp, Eye, MousePointer, Calendar, Download, Mail, Globe, MapPin, Smartphone, Monitor, Tablet } from 'lucide-react'
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer, BarChart, Bar, PieChart, Pie, Cell } from 'recharts'
import { useAuth } from '../contexts/AuthContext'

interface AnalyticsData {
  overview: {
    profile_views: number
    link_clicks: number
    unique_visitors: number
    conversion_rate: string
  }
  charts: Array<{
    date: string
    views: number
    clicks: number
  }>
  top_countries: Array<{
    visitor_country: string
    views: number
    unique_visitors: number
  }>
  top_cities: Array<{
    visitor_city: string
    visitor_country: string
    views: number
    unique_visitors: number
  }>
  top_platforms: Array<{
    link_platform: string
    clicks: number
    unique_visitors: number
  }>
  time_range: string
}

const Reports: React.FC = () => {
  const { user } = useAuth()
  const [timeRange, setTimeRange] = useState('7d')
  const [analyticsData, setAnalyticsData] = useState<AnalyticsData | null>(null)
  const [loading, setLoading] = useState(true)
  const [exportLoading, setExportLoading] = useState(false)
  const [emailReportLoading, setEmailReportLoading] = useState(false)
  const [showEmailModal, setShowEmailModal] = useState(false)
  const [message, setMessage] = useState('')
  const [messageType, setMessageType] = useState<'success' | 'error' | 'info'>('success')
  const [chartType, setChartType] = useState<'views' | 'clicks'>('views')

  // Mock data for fallback
  const mockStats = [
    {
      name: 'Total Views',
      value: '12,847',
      change: '+12.5%',
      changeType: 'positive',
      icon: Eye
    },
    {
      name: 'Link Clicks',
      value: '3,421',
      change: '+8.2%',
      changeType: 'positive',
      icon: MousePointer
    },
    {
      name: 'Conversion Rate',
      value: '26.6%',
      change: '+2.1%',
      changeType: 'positive',
      icon: TrendingUp
    },
    {
      name: 'Unique Visitors',
      value: '8,234',
      change: '+15.3%',
      changeType: 'positive',
      icon: Calendar
    }
  ]

  useEffect(() => {
    fetchAnalyticsData()
  }, [timeRange])

  // Update chart when chartType changes
  useEffect(() => {
    // This will trigger a re-render of the chart with the new data type
  }, [chartType])

  const fetchAnalyticsData = async () => {
    try {
      setLoading(true)
      const token = localStorage.getItem('token')
      
      if (!token) {
        console.error('No authentication token found')
        return
      }

      const response = await fetch(`http://localhost/linksphere/backend/api/analytics/overview?timeRange=${timeRange}`, {
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        }
      })

      if (response.ok) {
        const data = await response.json()
        setAnalyticsData(data.data)
      } else {
        console.error('Failed to fetch analytics data')
        // Use mock data as fallback
        setAnalyticsData(null)
      }
    } catch (error) {
      console.error('Error fetching analytics:', error)
      setAnalyticsData(null)
    } finally {
      setLoading(false)
    }
  }

  const handleExportCSV = async () => {
    try {
      setExportLoading(true)
      const token = localStorage.getItem('token')
      
      if (!token) {
        console.error('No authentication token found')
        setMessage('Authentication required for export')
        setMessageType('error')
        return
      }

      const response = await fetch('http://localhost/linksphere/backend/api/analytics/export', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          format: 'csv',
          timeRange
        })
      })

      if (response.ok) {
        const blob = await response.blob()
        const url = window.URL.createObjectURL(blob)
        const a = document.createElement('a')
        a.href = url
        a.download = `analytics_report_${timeRange}_${new Date().toISOString().split('T')[0]}.csv`
        document.body.appendChild(a)
        a.click()
        window.URL.revokeObjectURL(url)
        document.body.removeChild(a)
        
        setMessage('CSV report exported successfully!')
        setMessageType('success')
      } else {
        console.error('Export failed')
        setMessage('Failed to export CSV report')
        setMessageType('error')
      }
    } catch (error) {
      console.error('Export error:', error)
      setMessage('Error exporting CSV report')
      setMessageType('error')
    } finally {
      setExportLoading(false)
    }
  }

  const handleEmailReport = async () => {
    try {
      setEmailReportLoading(true)
      const token = localStorage.getItem('token')
      
      if (!token) {
        console.error('No authentication token found')
        setMessage('Authentication required for email report')
        setMessageType('error')
        return
      }

      const response = await fetch('http://localhost/linksphere/backend/api/analytics/email-report', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          timeRange,
          format: 'csv'
        })
      })

      if (response.ok) {
        const data = await response.json()
        setMessage(data.message || 'Email report sent successfully!')
        setMessageType('success')
        setShowEmailModal(false)
      } else {
        console.error('Email report failed')
        setMessage('Failed to send email report')
        setMessageType('error')
      }
    } catch (error) {
      console.error('Email report error:', error)
      setMessage('Error sending email report')
      setMessageType('error')
    } finally {
      setEmailReportLoading(false)
    }
  }

  const clearMessage = () => {
    setTimeout(() => setMessage(''), 5000)
  }

  useEffect(() => {
    if (message) {
      clearMessage()
    }
  }, [message])

  const stats = analyticsData ? [
    {
      name: 'Total Views',
      value: analyticsData.overview.profile_views.toLocaleString(),
      change: '+12.5%',
      changeType: 'positive',
      icon: Eye
    },
    {
      name: 'Link Clicks',
      value: analyticsData.overview.link_clicks.toLocaleString(),
      change: '+8.2%',
      changeType: 'positive',
      icon: MousePointer
    },
    {
      name: 'Conversion Rate',
      value: analyticsData.overview.conversion_rate,
      change: '+2.1%',
      changeType: 'positive',
      icon: TrendingUp
    },
    {
      name: 'Unique Visitors',
      value: analyticsData.overview.unique_visitors.toLocaleString(),
      change: '+15.3%',
      changeType: 'positive',
      icon: Calendar
    }
  ] : mockStats

  const chartData = analyticsData?.charts || []

  // Prepare data for pie charts
  const countryData = analyticsData?.top_countries.map(country => ({
    name: country.visitor_country,
    value: country.views
  })) || []

  const platformData = analyticsData?.top_platforms.map(platform => ({
    name: platform.link_platform,
    value: platform.clicks
  })) || []

  const COLORS = ['#0088FE', '#00C49F', '#FFBB28', '#FF8042', '#8884D8']

  // Get time range display text
  const getTimeRangeText = (range: string) => {
    switch (range) {
      case '7d': return 'Last 7 days'
      case '30d': return 'Last 30 days'
      case '90d': return 'Last 90 days'
      case '1y': return 'Last year'
      default: return 'Last 7 days'
    }
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Analytics & Reports</h1>
            <p className="text-gray-600 mt-1">
              Track your profile performance and visitor insights
            </p>
          </div>
          <div className="flex flex-col sm:flex-row items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-3">
            <select
              value={timeRange}
              onChange={(e) => setTimeRange(e.target.value)}
              className="input-field w-full sm:w-auto"
            >
              <option value="7d">Last 7 days</option>
              <option value="30d">Last 30 days</option>
              <option value="90d">Last 90 days</option>
              <option value="1y">Last year</option>
            </select>
            <div className="flex space-x-2 w-full sm:w-auto">
              <button 
                onClick={handleExportCSV}
                disabled={exportLoading}
                className="btn-outline inline-flex items-center w-full sm:w-auto justify-center group relative"
                title="Export CSV report with daily analytics data"
              >
                <Download className="w-4 h-4 mr-2" />
                {exportLoading ? 'Exporting...' : 'Export CSV'}
                
                {/* Enhanced Tooltip */}
                <div className="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-3 py-2 bg-gray-900 text-white text-xs rounded-lg opacity-0 group-hover:opacity-100 transition-opacity duration-200 pointer-events-none whitespace-nowrap z-10">
                  <div className="text-center">
                    <p className="font-medium mb-1">📊 Daily Analytics Report</p>
                    <p className="text-gray-300">User ID, Date, Total Views, Link Clicks, Conversion Rate, Unique Visitors</p>
                  </div>
                  <div className="absolute top-full left-1/2 transform -translate-x-1/2 w-0 h-0 border-l-4 border-r-4 border-t-4 border-transparent border-t-gray-900"></div>
                </div>
              </button>
              <button 
                onClick={() => setShowEmailModal(true)}
                className="btn-primary inline-flex items-center w-full sm:w-auto justify-center"
              >
                <Mail className="w-4 h-4 mr-2" />
                Email Report
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Message Display */}
      {message && (
        <div className={`p-4 rounded-lg flex items-center space-x-2 ${
          messageType === 'success' 
            ? 'bg-green-50 text-green-800 border border-green-200' 
            : messageType === 'error'
            ? 'bg-red-50 text-red-800 border border-red-200'
            : 'bg-blue-50 text-blue-800 border border-blue-200'
        }`}>
          <span className="text-sm font-medium">{message}</span>
        </div>
      )}

      {/* Stats Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        {stats.map((stat) => {
          const Icon = stat.icon
          return (
            <div key={stat.name} className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
              <div className="flex items-center">
                <div className="p-2 rounded-lg bg-primary-100">
                  <Icon className="w-6 h-6 text-primary-600" />
                </div>
                <div className="ml-4">
                  <p className="text-sm font-medium text-gray-600">{stat.name}</p>
                  <p className="text-2xl font-bold text-gray-900">{stat.value}</p>
                </div>
              </div>
              <div className="mt-4">
                <span className={`inline-flex items-center text-sm font-medium ${
                  stat.changeType === 'positive' ? 'text-green-600' : 'text-red-600'
                }`}>
                  {stat.change}
                </span>
                <span className="text-gray-500 text-sm ml-1">vs last period</span>
              </div>
            </div>
          )
        })}
      </div>

      {/* Charts and Data */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Traffic Overview Chart */}
        <div className="lg:col-span-2">
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center justify-between mb-6">
              <div>
                <h3 className="text-lg font-medium text-gray-900">Traffic Overview - {getTimeRangeText(timeRange)}</h3>
                {analyticsData && (
                  <p className="text-sm text-gray-500 mt-1">
                    Total {chartType === 'views' ? 'Views' : 'Clicks'}: {
                      chartType === 'views' 
                        ? analyticsData.overview.profile_views.toLocaleString()
                        : analyticsData.overview.link_clicks.toLocaleString()
                    }
                  </p>
                )}
              </div>
              <div className="flex space-x-2">
                <button 
                  onClick={() => setChartType('views')}
                  className={`px-3 py-1 text-sm rounded-md transition-colors ${
                    chartType === 'views' 
                      ? 'bg-primary-100 text-primary-700' 
                      : 'text-gray-600 hover:bg-gray-100'
                  }`}
                >
                  Views
                </button>
                <button 
                  onClick={() => setChartType('clicks')}
                  className={`px-3 py-1 text-sm rounded-md transition-colors ${
                    chartType === 'clicks' 
                      ? 'bg-primary-100 text-primary-700' 
                      : 'text-gray-600 hover:bg-gray-100'
                  }`}
                >
                  Clicks
                </button>
              </div>
            </div>
            <div className="mb-4">
              <div className="text-center">
                <span className={`inline-flex items-center px-3 py-1 rounded-full text-sm font-medium transition-all duration-300 ${
                  chartType === 'views' 
                    ? 'bg-blue-100 text-blue-800 scale-105' 
                    : 'bg-green-100 text-green-800 scale-105'
                }`}>
                  {chartType === 'views' ? '📊 Showing Profile Views' : '🖱️ Showing Link Clicks'}
                </span>
              </div>
            </div>
            <div className="h-64 transition-opacity duration-300">
              {loading ? (
                <div className="h-full bg-gray-50 rounded-lg flex items-center justify-center">
                  <div className="text-center text-gray-500">
                    <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600 mx-auto mb-2"></div>
                    <p>Loading analytics...</p>
                  </div>
                </div>
              ) : chartData.length > 0 ? (
                <ResponsiveContainer width="100%" height="100%">
                  <LineChart data={chartData}>
                    <CartesianGrid strokeDasharray="3 3" />
                    <XAxis 
                      dataKey="date" 
                      tick={{ fontSize: 12 }}
                      tickFormatter={(value) => new Date(value).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
                    />
                    <YAxis tick={{ fontSize: 12 }} />
                    <Tooltip 
                      labelFormatter={(value) => new Date(value).toLocaleDateString()}
                      formatter={(value, name) => [value, chartType === 'views' ? 'Profile Views' : 'Link Clicks']}
                    />
                    <Legend />
                    {chartType === 'views' && (
                      <Line 
                        type="monotone" 
                        dataKey="views" 
                        stroke="#3B82F6" 
                        strokeWidth={2} 
                        dot={{ fill: '#3B82F6' }} 
                        name="Profile Views"
                      />
                    )}
                    {chartType === 'clicks' && (
                      <Line 
                        type="monotone" 
                        dataKey="clicks" 
                        stroke="#10B981" 
                        strokeWidth={2} 
                        dot={{ fill: '#10B981' }} 
                        name="Link Clicks"
                      />
                    )}
                  </LineChart>
                </ResponsiveContainer>
              ) : (
                <div className="h-full bg-gray-50 rounded-lg flex items-center justify-center">
                  <div className="text-center text-gray-500">
                    <BarChart3 className="w-12 h-12 mx-auto mb-2 text-gray-300" />
                    <p>No data available for selected time range</p>
                  </div>
                </div>
              )}
            </div>
          </div>
        </div>

        {/* Top Performing Links */}
        <div className="lg:col-span-1">
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Top Performing Links</h3>
            <div className="space-y-4">
              {(analyticsData?.top_platforms || []).map((platform, index) => (
                <div key={platform.link_platform} className="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                  <div className="flex items-center space-x-3">
                    <div className="w-8 h-8 bg-primary-100 rounded-lg flex items-center justify-center">
                      <span className="text-sm font-medium text-primary-700">{index + 1}</span>
                    </div>
                    <div>
                      <p className="font-medium text-gray-900">{platform.link_platform}</p>
                      <p className="text-sm text-gray-500">{platform.clicks} clicks</p>
                    </div>
                  </div>
                  <div className="text-right">
                    <p className="text-sm font-medium text-gray-900">
                      {platform.clicks > 0 ? Math.round((platform.clicks / (analyticsData?.overview.profile_views || 1)) * 100) : 0}%
                    </p>
                    <p className="text-xs text-gray-500">CTR</p>
                  </div>
                </div>
              ))}
              {(!analyticsData?.top_platforms || analyticsData.top_platforms.length === 0) && (
                <div className="text-center text-gray-500 py-4">
                  <p>No link data available</p>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Geographic Data */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Top Countries */}
        <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
          <h3 className="text-lg font-medium text-gray-900 mb-4">Top Countries</h3>
          <div className="space-y-3">
            {analyticsData?.top_countries.map((country, index) => (
              <div key={country.visitor_country} className="flex items-center justify-between">
                <div className="flex items-center space-x-2">
                  <Globe className="w-4 h-4 text-gray-400" />
                  <span className="text-sm text-gray-600">{country.visitor_country}</span>
                </div>
                <div className="flex items-center space-x-2">
                  <div className="w-24 bg-gray-200 rounded-full h-2">
                    <div 
                      className="bg-primary-600 h-2 rounded-full" 
                      style={{ width: `${(country.views / (analyticsData.top_countries[0]?.views || 1)) * 100}%` }}
                    ></div>
                  </div>
                  <span className="text-sm font-medium text-gray-900">{country.views}</span>
                </div>
              </div>
            ))}
            {(!analyticsData?.top_countries || analyticsData.top_countries.length === 0) && (
              <div className="text-center text-gray-500 py-4">
                <p>No country data available</p>
              </div>
            )}
          </div>
        </div>

        {/* Top Cities */}
        <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
          <h3 className="text-lg font-medium text-gray-900 mb-4">Top Cities</h3>
          <div className="space-y-3">
            {analyticsData?.top_cities.map((city, index) => (
              <div key={`${city.visitor_city}-${city.visitor_country}`} className="flex items-center justify-between">
                <div className="flex items-center space-x-2">
                  <MapPin className="w-4 h-4 text-gray-400" />
                  <div>
                    <span className="text-sm text-gray-600">{city.visitor_city}</span>
                    <p className="text-xs text-gray-400">{city.visitor_country}</p>
                  </div>
                </div>
                <div className="flex items-center space-x-2">
                  <div className="w-20 bg-gray-200 rounded-full h-2">
                    <div 
                      className="bg-green-500 h-2 rounded-full" 
                      style={{ width: `${(city.views / (analyticsData.top_cities[0]?.views || 1)) * 100}%` }}
                    ></div>
                  </div>
                  <span className="text-sm font-medium text-gray-900">{city.views}</span>
                </div>
              </div>
            ))}
            {(!analyticsData?.top_cities || analyticsData.top_cities.length === 0) && (
              <div className="text-center text-gray-500 py-4">
                <p>No city data available</p>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Pie Charts */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Countries Distribution */}
        <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
          <h3 className="text-lg font-medium text-gray-900 mb-4">Countries Distribution</h3>
          <div className="h-64">
            {countryData.length > 0 ? (
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={countryData}
                    cx="50%"
                    cy="50%"
                    labelLine={false}
                    label={({ name, percent }) => `${name} ${(percent * 100).toFixed(0)}%`}
                    outerRadius={80}
                    fill="#8884d8"
                    dataKey="value"
                  >
                    {countryData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                    ))}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            ) : (
              <div className="h-full bg-gray-50 rounded-lg flex items-center justify-center">
                <div className="text-center text-gray-500">
                  <Globe className="w-12 h-12 mx-auto mb-2 text-gray-300" />
                  <p>No country data available</p>
                </div>
              </div>
            )}
          </div>
        </div>

        {/* Platforms Distribution */}
        <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
          <h3 className="text-lg font-medium text-gray-900 mb-4">Platforms Distribution</h3>
          <div className="h-64">
            {platformData.length > 0 ? (
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={platformData}
                    cx="50%"
                    cy="50%"
                    labelLine={false}
                    label={({ name, percent }) => `${name} ${(percent * 100).toFixed(0)}%`}
                    outerRadius={80}
                    fill="#8884d8"
                    dataKey="value"
                  >
                    {platformData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                    ))}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            ) : (
              <div className="h-full bg-gray-50 rounded-lg flex items-center justify-center">
                <div className="text-center text-gray-500">
                  <MousePointer className="w-12 h-12 mx-auto mb-2 text-gray-300" />
                  <p>No platform data available</p>
                </div>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Email Report Modal */}
      {showEmailModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-lg p-6 w-full max-w-md">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Email Analytics Report</h3>
            <div className="space-y-4">
              <div className="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div className="flex items-start space-x-3">
                  <div className="flex-shrink-0">
                    <Mail className="w-5 h-5 text-blue-600 mt-0.5" />
                  </div>
                  <div className="text-sm text-blue-800">
                    <p className="font-medium mb-1">Report Details</p>
                    <p>• Time Range: {getTimeRangeText(timeRange)}</p>
                    <p>• Format: CSV</p>
                    <p>• Recipient: {user?.email || 'Your registered email'}</p>
                    <p>• Content: Daily analytics with User ID, Date, Total Views, Link Clicks, Conversion Rate, and Unique Visitors</p>
                  </div>
                </div>
              </div>
              
              <div className="text-sm text-gray-600">
                <p>The CSV report will be automatically generated and emailed to your registered email address: <strong>{user?.email}</strong></p>
              </div>
            </div>
            <div className="flex space-x-3 mt-6">
              <button
                onClick={() => setShowEmailModal(false)}
                className="btn-outline flex-1"
              >
                Cancel
              </button>
              <button
                onClick={handleEmailReport}
                disabled={emailReportLoading}
                className="btn-primary flex-1"
              >
                {emailReportLoading ? 'Sending...' : 'Send Report'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export default Reports
