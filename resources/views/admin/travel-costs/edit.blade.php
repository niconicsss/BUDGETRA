@extends('layouts.admin')
@section('content')
<a href="{{ route('admin.travel-costs.index') }}" class="admin-back-link"><i class="fa-solid fa-arrow-left"></i> Back</a>
<div class="admin-card admin-form-card">
    <h1>Edit: {{ $destination->destination }}</h1>
    <form method="POST" action="{{ route('admin.travel-costs.update', $destination) }}">
        @csrf @method('PUT')
        <div class="admin-form-group">
            <label>Destination Name *</label>
            <input type="text" name="destination" value="{{ old('destination', $destination->destination) }}" class="admin-input" required>
            @error('destination')<div class="admin-form-error">{{ $message }}</div>@enderror
        </div>
        <div class="admin-form-group">
            <label>Cost Level *</label>
            <select name="cost_level" class="admin-input" required>
                @foreach($costLevels as $level)
                    <option value="{{ $level }}" {{ old('cost_level', $destination->cost_level) === $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-form-group">
            <label>Avg Hotel / night (₱)</label>
            <input type="number" min="0" step="1" name="hotel_avg_per_night" value="{{ old('hotel_avg_per_night', $destination->hotel_avg_per_night) }}" class="admin-input">
        </div>
        <div class="admin-form-group">
            <label>Avg Food &amp; dining / day (₱)</label>
            <input type="number" min="0" step="1" name="food_avg_per_day" value="{{ old('food_avg_per_day', $destination->food_avg_per_day) }}" class="admin-input">
        </div>
        <div class="admin-form-group">
            <label>Avg Local transport / day (₱)</label>
            <input type="number" min="0" step="1" name="transport_avg_per_day" value="{{ old('transport_avg_per_day', $destination->transport_avg_per_day) }}" class="admin-input">
        </div>
        <div class="admin-form-group">
            <label>Avg Tours &amp; fees / day (₱)</label>
            <input type="number" min="0" step="1" name="activities_avg_per_day" value="{{ old('activities_avg_per_day', $destination->activities_avg_per_day) }}" class="admin-input">
        </div>
        <div class="admin-form-group">
            <label>Why this cost level? (one reason per line)</label>
            <textarea name="price_reasons" class="admin-input" rows="4">{{ old('price_reasons', $destination->price_reasons) }}</textarea>
        </div>
        <div class="admin-form-group">
            <label>Category</label>
            <input type="text" name="category" value="{{ old('category', $destination->category) }}" class="admin-input">
        </div>
        <div class="admin-form-group">
            <label>Image URL</label>
            <input type="url" name="image_url" value="{{ old('image_url', $destination->image_url) }}" class="admin-input">
        </div>
        <div class="admin-form-group">
            <label>Description</label>
            <textarea name="description" class="admin-input" rows="3">{{ old('description', $destination->description) }}</textarea>
        </div>
        <button type="submit" class="admin-btn admin-btn-primary">Update</button>
    </form>
</div>
@endsection
