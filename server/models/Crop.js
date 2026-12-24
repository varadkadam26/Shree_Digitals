const mongoose = require('mongoose');

const cropSchema = new mongoose.Schema({
  name: {
    type: String,
    required: [true, 'Crop name is required']
  },
  scientificName: String,
  farm: {
    type: mongoose.Schema.Types.ObjectId,
    ref: 'Farm',
    required: true
  },
  field: {
    type: mongoose.Schema.Types.ObjectId,
    ref: 'Field'
  },
  variety: String,
  season: {
    type: String,
    enum: ['spring', 'summer', 'fall', 'winter', 'year-round']
  },
  plantingDate: Date,
  expectedHarvestDate: Date,
  actualHarvestDate: Date,
  growthStage: {
    type: String,
    enum: ['planning', 'seedling', 'vegetative', 'flowering', 'fruiting', 'harvest', 'completed'],
    default: 'planning'
  },
  status: {
    type: String,
    enum: ['active', 'completed', 'failed', 'planned'],
    default: 'active'
  },
  plantCount: Number,
  spacing: String,
  expectedYield: Number,
  actualYield: Number,
  yieldUnit: {
    type: String,
    default: 'kg'
  },
  irrigationSchedule: {
    frequency: String,
    amount: Number,
    unit: String
  },
  soilRequirements: {
    phMin: Number,
    phMax: Number,
    temperatureMin: Number,
    temperatureMax: Number,
    rainfallMin: Number
  },
  pestIssues: [{
    name: String,
    severity: { type: String, enum: ['low', 'medium', 'high'] },
    detectedDate: Date,
    treatment: String
  }],
  diseaseIssues: [{
    name: String,
    severity: { type: String, enum: ['low', 'medium', 'high'] },
    detectedDate: Date,
    treatment: String
  }],
  fertilization: [{
    type: { type: String, enum: ['organic', 'inorganic', 'bio'] },
    name: String,
    amount: Number,
    appliedDate: Date
  }],
  aiRecommendations: {
    risks: [String],
    suggestions: [String],
    waterNeeds: String,
    harvestPrediction: String
  },
  notes: String,
  createdAt: {
    type: Date,
    default: Date.now
  }
});

module.exports = mongoose.model('Crop', cropSchema);