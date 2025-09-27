import React from 'react'
import { Link } from 'react-router-dom'
import { ArrowRight, Check, Star, Zap, Users, BarChart3, Calendar, MessageCircle } from 'lucide-react'

const Home: React.FC = () => {
  const features = [
    {
      icon: <Zap className="w-6 h-6" />,
      title: "Lightning Fast",
      description: "Create and customize your profile in minutes with our intuitive drag-and-drop editor."
    },
    {
      icon: <Users className="w-6 h-6" />,
      title: "Team Collaboration",
      description: "Invite team members with different roles and permissions for seamless collaboration."
    },
    {
      icon: <BarChart3 className="w-6 h-6" />,
      title: "Deep Analytics",
      description: "Track profile visits, link clicks, and visitor behavior with comprehensive analytics."
    },
    {
      icon: <Calendar className="w-6 h-6" />,
      title: "Booking Integration",
      description: "Embed calendar functionality for easy appointment scheduling and management."
    },
    {
      icon: <MessageCircle className="w-6 h-6" />,
      title: "Live Support",
      description: "Get help when you need it with our 24/7 support system and live chat."
    }
  ]

  const plans = [
    {
      name: "Free",
      price: "$0",
      period: "/month",
      description: "Perfect for getting started",
      features: [
        "1 Profile",
        "Basic Analytics",
        "Standard Themes",
        "Email Support"
      ],
      buttonText: "Get Started",
      popular: false
    },
    {
      name: "Pro",
      price: "$9",
      period: "/month",
      description: "Great for professionals",
      features: [
        "5 Profiles",
        "Advanced Analytics",
        "Custom Themes",
        "Priority Support",
        "QR Code Generation",
        "Team Access (2 members)"
      ],
      buttonText: "Start Pro",
      popular: true
    },
    {
      name: "Premium",
      price: "$19",
      period: "/month",
      description: "For teams and businesses",
      features: [
        "Unlimited Profiles",
        "Premium Analytics",
        "Custom CSS",
        "24/7 Support",
        "Advanced QR Codes",
        "Team Access (10 members)",
        "API Access",
        "White-label Options"
      ],
      buttonText: "Start Premium",
      popular: false
    }
  ]

  return (
    <div className="min-h-screen bg-gray-900 relative overflow-hidden">
      {/* Abstract Geometric Shapes Background */}
      <div className="absolute inset-0 overflow-hidden pointer-events-none">
        {/* Top Right Cluster */}
        <div className="absolute top-20 right-20">
          <div className="w-32 h-32 bg-gray-800 rotate-45 transform"></div>
          <div className="w-24 h-24 bg-blue-600 rotate-12 transform -mt-16 ml-8"></div>
          <div className="w-16 h-16 bg-gray-700 rotate-45 transform mt-4 ml-16"></div>
        </div>
        
        {/* Top Left */}
        <div className="absolute top-32 left-20">
          <div className="w-20 h-20 bg-blue-500 rotate-45 transform"></div>
          <div className="w-12 h-12 bg-gray-700 rotate-12 transform -mt-8 ml-12"></div>
        </div>
        
        {/* Bottom Left */}
        <div className="absolute bottom-32 left-32">
          <div className="w-40 h-40 bg-blue-600 rotate-45 transform"></div>
          <div className="w-16 h-16 bg-gray-800 rotate-12 transform -mt-12 ml-20"></div>
        </div>
        
        {/* Bottom Right */}
        <div className="absolute bottom-20 right-32">
          <div className="w-28 h-28 bg-gray-700 rotate-45 transform"></div>
          <div className="w-20 h-20 bg-blue-500 rotate-12 transform -mt-16 ml-16"></div>
        </div>
        
        {/* Curved Lines */}
        <div className="absolute top-1/4 left-1/4 w-64 h-64 border border-blue-400/20 rounded-full"></div>
        <div className="absolute bottom-1/4 right-1/4 w-48 h-48 border border-blue-400/20 rounded-full"></div>
        
        {/* Dots Pattern */}
        <div className="absolute top-1/3 left-1/3 w-32 h-32">
          <div className="w-2 h-2 bg-white rounded-full absolute top-0 left-0"></div>
          <div className="w-2 h-2 bg-white rounded-full absolute top-8 left-8"></div>
          <div className="w-2 h-2 bg-white rounded-full absolute top-16 left-16"></div>
          <div className="w-2 h-2 bg-white rounded-full absolute top-24 left-24"></div>
        </div>
      </div>

      {/* Navigation */}
      <nav className="relative z-10 px-4 py-4 sm:px-6 lg:px-8">
        <div className="max-w-7xl mx-auto flex items-center justify-between">
          <div className="flex items-center">
            <div className="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
              <span className="text-white font-bold text-lg">L</span>
            </div>
            <span className="ml-2 text-xl font-bold text-white">LinkSphere</span>
          </div>
          <div className="hidden md:flex items-center space-x-6">
            <Link to="/login" className="text-gray-300 hover:text-white transition-colors">
              Sign In
            </Link>
            <Link to="/register" className="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
              Get Started
            </Link>
          </div>
          <div className="md:hidden">
            <Link to="/login" className="bg-blue-600 text-white text-sm px-3 py-2 rounded-lg">
              Sign In
            </Link>
          </div>
        </div>
      </nav>

      {/* Hero Section */}
      <section className="relative px-4 py-20 sm:px-6 lg:px-8 lg:py-32">
        <div className="max-w-7xl mx-auto text-center">
          <h1 className="text-4xl sm:text-5xl lg:text-6xl font-bold text-white mb-6">
            Your Digital Identity
            <span className="text-blue-400 block">Starts Here</span>
          </h1>
          <p className="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
            Create stunning custom profiles that showcase your social links, collaborations, and brand. 
            Perfect for influencers, businesses, and professionals.
          </p>
          <div className="flex flex-col sm:flex-row gap-4 justify-center">
            <Link to="/register" className="bg-blue-600 hover:bg-blue-700 text-white text-lg px-8 py-4 rounded-lg transition-colors inline-flex items-center">
              Start Building Your Profile
              <ArrowRight className="ml-2 w-5 h-5" />
            </Link>
            <Link to="/demo" className="bg-gray-800 hover:bg-gray-700 text-white border border-gray-600 text-lg px-8 py-4 rounded-lg transition-colors">
              View Demo
            </Link>
          </div>
        </div>
      </section>

      {/* Features Section */}
      <section className="px-4 py-20 sm:px-6 lg:px-8 relative">
        <div className="max-w-7xl mx-auto">
          <div className="text-center mb-16">
            <h2 className="text-3xl sm:text-4xl font-bold text-white mb-4">
              Everything You Need to Succeed
            </h2>
            <p className="text-xl text-gray-300 max-w-2xl mx-auto">
              Powerful features designed to help you create, manage, and grow your digital presence.
            </p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            {features.map((feature, index) => (
              <div key={index} className="bg-gray-800 border border-gray-700 rounded-lg p-6 text-center group hover:border-blue-500 transition-colors">
                <div className="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center mx-auto mb-4 group-hover:bg-blue-500/30 transition-colors">
                  <div className="text-blue-400">
                    {feature.icon}
                  </div>
                </div>
                <h3 className="text-xl font-semibold text-white mb-2">{feature.title}</h3>
                <p className="text-gray-300">{feature.description}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Pricing Section */}
      <section className="px-4 py-20 sm:px-6 lg:px-8 relative">
        <div className="max-w-7xl mx-auto">
          <div className="text-center mb-16">
            <h2 className="text-3xl sm:text-4xl font-bold text-white mb-4">
              Choose Your Plan
            </h2>
            <p className="text-xl text-gray-300 max-w-2xl mx-auto">
              Start free and upgrade as you grow. All plans include our core features.
            </p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            {plans.map((plan, index) => (
              <div key={index} className={`bg-gray-800 border border-gray-700 rounded-lg p-6 relative ${plan.popular ? 'ring-2 ring-blue-500 scale-105' : ''}`}>
                {plan.popular && (
                  <div className="absolute -top-3 left-1/2 transform -translate-x-1/2">
                    <span className="bg-blue-600 text-white px-3 py-1 rounded-full text-sm font-medium">
                      Most Popular
                    </span>
                  </div>
                )}
                <div className="text-center">
                  <h3 className="text-2xl font-bold text-white mb-2">{plan.name}</h3>
                  <div className="mb-4">
                    <span className="text-4xl font-bold text-white">{plan.price}</span>
                    <span className="text-gray-400">{plan.period}</span>
                  </div>
                  <p className="text-gray-300 mb-6">{plan.description}</p>
                  <ul className="text-left space-y-3 mb-8">
                    {plan.features.map((feature, featureIndex) => (
                      <li key={featureIndex} className="flex items-center">
                        <Check className="w-5 h-5 text-green-400 mr-3 flex-shrink-0" />
                        <span className="text-gray-300">{feature}</span>
                      </li>
                    ))}
                  </ul>
                  <Link 
                    to={plan.name === "Free" ? "/register" : "/register"} 
                    className={`w-full block text-center py-3 px-6 rounded-lg font-medium transition-colors ${
                      plan.popular 
                        ? 'bg-blue-600 hover:bg-blue-700 text-white' 
                        : 'bg-gray-700 hover:bg-gray-600 text-white'
                    }`}
                  >
                    {plan.buttonText}
                  </Link>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* CTA Section */}
      <section className="px-4 py-20 sm:px-6 lg:px-8 bg-blue-600 relative">
        <div className="max-w-4xl mx-auto text-center">
          <h2 className="text-3xl sm:text-4xl font-bold text-white mb-4">
            Ready to Build Your Digital Identity?
          </h2>
          <p className="text-xl text-blue-100 mb-8">
            Join thousands of creators, businesses, and professionals who trust LinkSphere.
          </p>
          <Link to="/register" className="bg-white text-blue-600 hover:bg-gray-100 text-lg font-medium px-8 py-4 rounded-lg transition-colors inline-flex items-center">
            Get Started Free
            <ArrowRight className="ml-2 w-5 h-5" />
          </Link>
        </div>
      </section>

      {/* Footer */}
      <footer className="bg-gray-950 text-white px-4 py-12 sm:px-6 lg:px-8 relative">
        <div className="max-w-7xl mx-auto">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
              <div className="flex items-center mb-4">
                <div className="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
                  <span className="text-white font-bold text-lg">L</span>
                </div>
                <span className="ml-2 text-xl font-bold">LinkSphere</span>
              </div>
              <p className="text-gray-400">
                Your complete digital identity solution for the modern world.
              </p>
            </div>
            <div>
              <h3 className="font-semibold mb-4">Product</h3>
              <ul className="space-y-2 text-gray-400">
                <li><a href="#" className="hover:text-white transition-colors">Features</a></li>
                <li><a href="#" className="hover:text-white transition-colors">Pricing</a></li>
                <li><a href="#" className="hover:text-white transition-colors">API</a></li>
              </ul>
            </div>
            <div>
              <h3 className="font-semibold mb-4">Company</h3>
              <ul className="space-y-2 text-gray-400">
                <li><a href="#" className="hover:text-white transition-colors">About</a></li>
                <li><a href="#" className="hover:text-white transition-colors">Blog</a></li>
                <li><a href="#" className="hover:text-white transition-colors">Careers</a></li>
              </ul>
            </div>
            <div>
              <h3 className="font-semibold mb-4">Support</h3>
              <ul className="space-y-2 text-gray-400">
                <li><a href="#" className="hover:text-white transition-colors">Help Center</a></li>
                <li><a href="#" className="hover:text-white transition-colors">Contact</a></li>
                <li><a href="#" className="hover:text-white transition-colors">Status</a></li>
              </ul>
            </div>
          </div>
          <div className="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
            <p>&copy; 2024 LinkSphere. All rights reserved.</p>
          </div>
        </div>
      </footer>
    </div>
  )
}

export default Home
