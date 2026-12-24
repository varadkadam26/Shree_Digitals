const asyncHandler = require('express-async-handler');
const Crop = require('../models/Crop');
const Farm = require('../models/Farm');
const Field = require('../models/Field');

// AI Crop Health Analysis
const analyzeCropHealth = asyncHandler(async (req, res) => {
  const { cropId, fieldData, weatherData } = req.body;

  const crop = await Crop.findById(cropId)
    .populate('farm', 'name location')
    .populate('field', 'name area soilType irrigationType');

  if (!crop) {
    res.status(404);
    throw new Error('Crop not found');
  }

  // AI Analysis Logic
  const analysis = {
    cropId: crop._id,
    cropName: crop.name,
    farm: crop.farm?.name || 'Unknown',
    field: crop.field?.name || 'Unknown',
    healthScore: 0,
    status: 'healthy',
    riskFactors: [],
    recommendations: [],
    weatherImpact: {},
    soilHealth: {},
    timestamp: new Date()
  };

  // Weather impact analysis
  if (weatherData) {
    analysis.weatherImpact = {
      temperature: {
        current: weatherData.temperature?.current || 0,
        optimal: crop.soilRequirements?.temperatureMin || 15,
        status: 'optimal'
      },
      precipitation: {
        forecasted: weatherData.precipitation?.amount || 0,
        waterNeeds: crop.irrigationSchedule?.amount || 20,
        status: 'adequate'
      },
      humidity: {
        current: weatherData.humidity || 0,
        optimal: { min: 40, max: 80 },
        status: 'good'
      }
    };

    // Analyze weather risks
    if (weatherData.precipitation?.amount > 50) {
      analysis.riskFactors.push({
        type: 'weather',
        severity: 'medium',
        message: 'Heavy rainfall expected - risk of waterlogging',
        recommendation: 'Ensure proper drainage and consider delaying irrigation'
      });
    }

    if (weatherData.humidity > 85) {
      analysis.riskFactors.push({
        type: 'disease',
        severity: 'high',
        message: 'High humidity increases fungal disease risk',
        recommendation: 'Monitor for early signs of powdery mildew and rust'
      });
    }

    if (weatherData.temperature?.current > 35) {
      analysis.riskFactors.push({
        type: 'heat',
        severity: 'high',
        message: 'Extreme heat detected',
        recommendation: 'Increase irrigation frequency and provide shade if possible'
      });
    }
  }

  // Soil health analysis
  if (crop.field) {
    const field = crop.field;
    const soilPH = field.soilPH || 6.5;
    const organicMatter = field.organicMatter || 3;

    analysis.soilHealth = {
      ph: soilPH,
      phStatus: soilPH >= 6 && soilPH <= 7.5 ? 'optimal' : 'needs adjustment',
      organicMatter: organicMatter,
      organicMatterStatus: organicMatter >= 3 ? 'adequate' : 'low',
      drainage: field.drainage,
      irrigationType: field.irrigationType
    };

    if (soilPH < 5.5 || soilPH > 8) {
      analysis.riskFactors.push({
        type: 'soil',
        severity: 'high',
        message: `Soil pH ${soilPH} is outside optimal range`,
        recommendation: 'Test soil and apply appropriate amendments (lime for acidic, sulfur for alkaline)'
      });
    }

    if (organicMatter < 2) {
      analysis.riskFactors.push({
        type: 'soil',
        severity: 'medium',
        message: 'Low organic matter content',
        recommendation: 'Add compost or green manure to improve soil structure'
      });
    }
  }

  // Growth stage analysis
  const stages = ['seedling', 'vegetative', 'flowering', 'fruiting'];
  const currentStageIndex = stages.indexOf(crop.growthStage);

  if (currentStageIndex === -1) {
    analysis.recommendations.push({
      priority: 'high',
      action: 'Update growth stage',
      reason: 'Growth stage not recognized'
    });
  }

  // Calculate health score (0-100)
  let healthScore = 100;

  // Deduct for risk factors
  const riskDeductions = {
    low: 5,
    medium: 15,
    high: 25
  };

  analysis.riskFactors.forEach(risk => {
    healthScore -= riskDeductions[risk.severity] || 5;
  });

  analysis.healthScore = Math.max(0, Math.min(100, healthScore));

  // Determine overall status
  if (analysis.healthScore >= 80) {
    analysis.status = 'healthy';
  } else if (analysis.healthScore >= 60) {
    analysis.status = 'warning';
  } else if (analysis.healthScore >= 40) {
    analysis.status = 'concern';
  } else {
    analysis.status = 'critical';
  }

  // Add general recommendations based on growth stage
  if (crop.growthStage === 'seedling') {
    analysis.recommendations.push({
      priority: 'high',
      action: 'Apply starter fertilizer',
      reason: 'Promote strong early growth'
    });
  }

  if (crop.growthStage === 'flowering') {
    analysis.recommendations.push({
      priority: 'medium',
      action: 'Avoid pesticide application',
      reason: 'Protect pollinators during bloom'
    });
    analysis.recommendations.push({
      priority: 'high',
      action: 'Maintain consistent irrigation',
      reason: 'Critical for fruit set'
    });
  }

  // Add pest/disease monitoring recommendations
  if (crop.pestIssues && crop.pestIssues.length > 0) {
    const activePests = crop.pestIssues.filter(p =>
      new Date(p.detectedDate) > new Date(Date.now() - 30 * 24 * 60 * 60 * 1000)
    );

    if (activePests.length > 0) {
      analysis.riskFactors.push({
        type: 'pest',
        severity: 'high',
        message: `${activePests.length} active pest issue(s) detected`,
        recommendation: 'Continue monitoring and follow treatment schedule'
      });
    }
  }

  // Add disease monitoring recommendations
  if (crop.diseaseIssues && crop.diseaseIssues.length > 0) {
    const activeDiseases = crop.diseaseIssues.filter(d =>
      new Date(d.detectedDate) > new Date(Date.now() - 30 * 24 * 60 * 60 * 1000)
    );

    if (activeDiseases.length > 0) {
      analysis.riskFactors.push({
        type: 'disease',
        severity: 'critical',
        message: `${activeDiseases.length} active disease issue(s) detected`,
        recommendation: 'Implement immediate treatment plan'
      });
    }
  }

  res.json(analysis);
});

// @desc    Get all analyses for dashboard
// @route   GET /api/analysis/overview
// @access  Public
const getAnalysisOverview = asyncHandler(async (req, res) => {
  const crops = await Crop.find({ status: 'active' })
    .populate('farm', 'name')
    .populate('field', 'name soilType');

  const overview = {
    totalActiveCrops: crops.length,
    cropsByHealthStatus: {
      healthy: 0,
      warning: 0,
      concern: 0,
      critical: 0
    },
    topRisks: [],
    farmHealth: {},
    analysisDate: new Date()
  };

  crops.forEach(crop => {
    const analysis = {
      ...analyzeCropHealth({ body: { cropId: crop._id } }).then(r => r).catch(() => ({}))
    };
  });

  // Simplified overview without deep analysis
  const stageDistribution = {};
  crops.forEach(crop => {
    const stage = crop.growthStage || 'unknown';
    stageDistribution[stage] = (stageDistribution[stage] || 0) + 1;
  });

  overview.stageDistribution = stageDistribution;

  // Farm distribution
  const farmCounts = {};
  crops.forEach(crop => {
    const farmName = crop.farm?.name || 'Unknown';
    farmCounts[farmName] = (farmCounts[farmName] || 0) + 1;
  });
  overview.farmDistribution = farmCounts;

  // Calculate risk summary
  const riskSummary = {
    soilIssues: 0,
    pestIssues: 0,
    diseaseIssues: 0,
    weatherRisks: 0
  };

  crops.forEach(crop => {
    if (crop.pestIssues?.length > 0) riskSummary.pestIssues++;
    if (crop.diseaseIssues?.length > 0) riskSummary.diseaseIssues++;
  });

  overview.riskSummary = riskSummary;

  res.json(overview);
});

// @desc    Get predictive yield analysis
// @route   GET /api/analysis/yield-prediction/:cropId
// @access  Public
const getYieldPrediction = asyncHandler(async (req, res) => {
  const { cropId } = req.params;
  const { weatherData, historicalData } = req.query;

  const crop = await Crop.findById(cropId)
    .populate('farm', 'name')
    .populate('field', 'name area soilType');

  if (!crop) {
    res.status(404);
    throw new Error('Crop not found');
  }

  // Yield prediction algorithm
  const prediction = {
    cropId: crop._id,
    cropName: crop.name,
    farm: crop.farm?.name || 'Unknown',
    field: crop.field?.name || 'Unknown',
    predictionDate: new Date(),
    expectedYield: crop.expectedYield || 0,
    predictedYield: 0,
    confidence: 0,
    factors: []
  };

  let yieldScore = 1.0;
  const factors = [];

  // Factor: Growth stage
  const growthStageFactors = {
    seedling: 0.3,
    vegetative: 0.6,
    flowering: 0.85,
    fruiting: 1.0,
    harvest: 1.0
  };

  const stageFactor = growthStageFactors[crop.growthStage] || 0.5;
  factors.push({
    name: 'Growth Stage',
    value: crop.growthStage,
    impact: 'positive',
    multiplier: stageFactor
  });

  yieldScore *= stageFactor;

  // Factor: Soil health
  if (crop.field) {
    const soilPH = crop.field.soilPH || 6.5;
    const organicMatter = crop.field.organicMatter || 3;

    let soilFactor = 1.0;

    if (soilPH >= 6 && soilPH <= 7.5) {
      factors.push({
        name: 'Soil pH',
        value: soilPH,
        impact: 'optimal',
        multiplier: 1.0
      });
    } else {
      soilFactor = 0.8;
      factors.push({
        name: 'Soil pH',
        value: soilPH,
        impact: 'suboptimal',
        multiplier: soilFactor
      });
    }

    if (organicMatter >= 3) {
      factors.push({
        name: 'Organic Matter',
        value: `${organicMatter}%`,
        impact: 'good',
        multiplier: 1.0
      });
    } else {
      soilFactor *= 0.9;
      factors.push({
        name: 'Organic Matter',
        value: `${organicMatter}%`,
        impact: 'low',
        multiplier: soilFactor
      });
    }

    yieldScore *= soilFactor;
  }

  // Factor: Pest/Disease history
  let pestFactor = 1.0;
  if (crop.pestIssues && crop.pestIssues.length > 0) {
    const recentPests = crop.pestIssues.filter(p =>
      new Date(p.detectedDate) > new Date(Date.now() - 60 * 24 * 60 * 60 * 1000)
    );
    pestFactor = Math.max(0.5, 1 - (recentPests.length * 0.1));
    factors.push({
      name: 'Pest Pressure',
      value: recentPests.length,
      impact: 'negative',
      multiplier: pestFactor
    });
  }

  let diseaseFactor = 1.0;
  if (crop.diseaseIssues && crop.diseaseIssues.length > 0) {
    const recentDiseases = crop.diseaseIssues.filter(d =>
      new Date(d.detectedDate) > new Date(Date.now() - 60 * 24 * 60 * 60 * 1000)
    );
    diseaseFactor = Math.max(0.5, 1 - (recentDiseases.length * 0.15));
    factors.push({
      name: 'Disease Pressure',
      value: recentDiseases.length,
      impact: 'negative',
      multiplier: diseaseFactor
    });
  }

  yieldScore *= pestFactor * diseaseFactor;

  // Calculate predicted yield
  const baseYield = crop.expectedYield || 1000;
  prediction.predictedYield = Math.round(baseYield * yieldScore);
  prediction.confidence = Math.round(50 + (yieldScore * 50)); // 50-100%

  // Determine overall recommendation
  if (yieldScore >= 0.9) {
    prediction.recommendation = 'Excellent conditions - expected yield near or above target';
  } else if (yieldScore >= 0.7) {
    prediction.recommendation = 'Good conditions - minor improvements recommended';
  } else if (yieldScore >= 0.5) {
    prediction.recommendation = 'Moderate conditions - significant management changes needed';
  } else {
    prediction.recommendation = 'Poor conditions - review crop viability and consider replanting';
  }

  prediction.factors = factors;

  res.json(prediction);
});

module.exports = {
  analyzeCropHealth,
  getAnalysisOverview,
  getYieldPrediction
};